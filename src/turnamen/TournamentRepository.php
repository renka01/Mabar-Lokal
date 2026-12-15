<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

use MabarLokal\Core\ServiceException;
use PDO;

/** Semua query SQL untuk tabel tournaments, tournament_teams, tournament_matches. */
final class TournamentRepository
{
    public function __construct(private PDO $pdo) {}

    public function find(string $key): ?array
    {
        $sql = "SELECT t.*, (SELECT COUNT(*) FROM tournament_teams tt WHERE tt.tournament_id=t.id AND tt.status IN ('verified','pending')) AS registered_count FROM tournaments t";
        if (ctype_digit($key)) {
            $stmt = $this->pdo->prepare($sql . ' WHERE t.id = ? OR t.slug = ? LIMIT 1');
            $stmt->execute([(int) $key, $key]);
        } else {
            $stmt = $this->pdo->prepare($sql . ' WHERE t.slug = ? LIMIT 1');
            $stmt->execute([$key]);
        }
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function all(): array
    {
        return $this->pdo->query("SELECT t.*, (SELECT COUNT(*) FROM tournament_teams tt WHERE tt.tournament_id=t.id AND tt.status IN ('verified','pending')) AS registered_count FROM tournaments t ORDER BY t.is_featured DESC, t.created_at DESC, t.id DESC")->fetchAll();
    }

    public function insert(CompetitionEvent $event): int
    {
        $data = $event->toArray();
        $stmt = $this->pdo->prepare('INSERT INTO tournaments
            (slug, creator_user_id, title, game, category, status_label, status_badge, status_type, is_featured,
             city, location, schedule_text, prize_pool, fee_label, max_teams, format_label, organizer,
             poster_path, game_icon, description, prize_distribution_json, bracket_json, winner_team,
             runner_up_team, final_score)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id');
        $stmt->execute([
            $data['slug'], $data['creator_user_id'], $data['title'], $data['game'], $data['category'],
            $data['status_label'], $data['status_badge'], $data['status_type'], $data['is_featured'],
            $data['city'], $data['location'], $data['schedule_text'], $data['prize_pool'], $data['fee_label'],
            $data['max_teams'], $data['format_label'], $data['organizer'], $data['poster_path'], $data['game_icon'],
            $data['description'], $this->encodeJson($data['prize_distribution_json']), $this->encodeJson($data['bracket_json']),
            $data['winner_team'], $data['runner_up_team'], $data['final_score'],
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function update(CompetitionEvent $event): void
    {
        if ($event->getId() === null) throw new ServiceException('ID turnamen wajib tersedia untuk perubahan.', 422);
        $data = $event->toArray();
        $stmt = $this->pdo->prepare('UPDATE tournaments SET title=?, game=?, category=?, status_label=?, status_badge=?, status_type=?, is_featured=?, city=?, location=?, schedule_text=?, prize_pool=?, fee_label=?, max_teams=?, format_label=?, organizer=?, poster_path=?, game_icon=?, description=?, prize_distribution_json=?, bracket_json=?, winner_team=?, runner_up_team=?, final_score=? WHERE id=?');
        $stmt->execute([
            $data['title'], $data['game'], $data['category'], $data['status_label'], $data['status_badge'],
            $data['status_type'], $data['is_featured'], $data['city'], $data['location'], $data['schedule_text'],
            $data['prize_pool'], $data['fee_label'], $data['max_teams'], $data['format_label'], $data['organizer'],
            $data['poster_path'], $data['game_icon'], $data['description'],
            $this->encodeJson($data['prize_distribution_json']), $this->encodeJson($data['bracket_json']),
            $data['winner_team'], $data['runner_up_team'], $data['final_score'], $event->getId(),
        ]);
        if ($stmt->rowCount() === 0) {
            $exists = $this->pdo->prepare('SELECT 1 FROM tournaments WHERE id=?');
            $exists->execute([$event->getId()]);
            if (!$exists->fetchColumn()) throw new ServiceException('Turnamen tidak ditemukan.', 404);
        }
    }

    public function insertTeam(TournamentTeam $team): int
    {
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT max_teams FROM tournaments WHERE id = ? FOR UPDATE');
            $lock->execute([$team->tournamentId()]);
            $max = $lock->fetchColumn();
            if ($max === false) throw new ServiceException('Turnamen tidak ditemukan.', 404);

            if ($team->userId() !== null) {
                $duplicate = $this->pdo->prepare("SELECT 1 FROM tournament_teams WHERE tournament_id=? AND user_id=? AND status <> 'rejected' LIMIT 1");
                $duplicate->execute([$team->tournamentId(), $team->userId()]);
                if ($duplicate->fetchColumn()) throw new ServiceException('Anda sudah memiliki tim yang terdaftar di turnamen ini.', 409);
            }

            $count = $this->pdo->prepare("SELECT COUNT(*) FROM tournament_teams WHERE tournament_id=? AND status IN ('verified','pending')");
            $count->execute([$team->tournamentId()]);
            $registered = (int) $count->fetchColumn();
            if ($registered >= (int) $max) throw new ServiceException('Kapasitas turnamen sudah penuh.', 409);

            $insert = $this->pdo->prepare("INSERT INTO tournament_teams (tournament_id,user_id,team_name,captain_name,captain_contact,city,roster_json,seed_label,status) VALUES (?,?,?,?,?,?,?,?,'pending') RETURNING id");
            $insert->execute([
                $team->tournamentId(), $team->userId(), $team->name(), $team->captain(), $team->contact(), $team->city(),
                $this->encodeJson($team->roster()), $team->seedLabel() ?? ('Seed #' . ($registered + 1)),
            ]);
            $id = (int) $insert->fetchColumn();
            $this->pdo->commit();
            return $id;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
    }

    public function teamsForTournament(int $tournamentId, bool $includeRejected = false): array
    {
        $statusFilter = $includeRejected ? '' : " AND status <> 'rejected'";
        $stmt = $this->pdo->prepare("SELECT * FROM tournament_teams WHERE tournament_id = ?{$statusFilter} ORDER BY CASE WHEN status='verified' THEN 0 ELSE 1 END, created_at, id");
        $stmt->execute([$tournamentId]);
        return $stmt->fetchAll();
    }

    public function cancelTeamRegistration(int $tournamentId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM tournament_teams WHERE tournament_id=? AND user_id=?');
        $stmt->execute([$tournamentId, $userId]);
        return $stmt->rowCount() > 0;
    }

    public function setTeamVerification(int $tournamentId, int $teamId, bool $accepted, int $maxTeams): string
    {
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT id FROM tournaments WHERE id=? FOR UPDATE');
            $lock->execute([$tournamentId]);
            if (!$lock->fetchColumn()) throw new ServiceException('Turnamen tidak ditemukan.', 404);

            $team = $this->pdo->prepare('SELECT status FROM tournament_teams WHERE id=? AND tournament_id=? FOR UPDATE');
            $team->execute([$teamId, $tournamentId]);
            $oldStatus = $team->fetchColumn();
            if ($oldStatus === false) throw new ServiceException('Data pendaftar tidak ditemukan.', 404);
            if ($accepted && $oldStatus !== 'verified') {
                $count = $this->pdo->prepare("SELECT COUNT(*) FROM tournament_teams WHERE tournament_id=? AND status='verified'");
                $count->execute([$tournamentId]);
                if ((int) $count->fetchColumn() >= $maxTeams) throw new ServiceException('Kuota tim terverifikasi sudah penuh.', 409);
            }
            $status = $accepted ? 'verified' : 'rejected';
            $update = $this->pdo->prepare('UPDATE tournament_teams SET status=? WHERE id=? AND tournament_id=?');
            $update->execute([$status, $teamId, $tournamentId]);
            $this->pdo->commit();
            return $status;
        } catch (\Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
    }

    public function matchesForTournament(int $tournamentId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM tournament_matches WHERE tournament_id=? ORDER BY match_order, id');
        $stmt->execute([$tournamentId]);
        return $stmt->fetchAll();
    }

    public function saveMatch(TournamentMatch $match): int
    {
        if ($match->id() !== null) {
            $stmt = $this->pdo->prepare('UPDATE tournament_matches SET round_name=?, match_order=?, team_a_name=?, team_b_name=?, score_a=?, score_b=?, winner_name=?, schedule_label=?, status=? WHERE id=? AND tournament_id=?');
            $stmt->execute([
                $match->roundName(), $match->matchOrder(), $match->teamAName(), $match->teamBName(),
                $match->scoreA(), $match->scoreB(), $match->winnerName(), $match->scheduleLabel(),
                $match->status(), $match->id(), $match->tournamentId(),
            ]);
            if ($stmt->rowCount() === 0) {
                $exists = $this->pdo->prepare('SELECT 1 FROM tournament_matches WHERE id=? AND tournament_id=?');
                $exists->execute([$match->id(), $match->tournamentId()]);
                if (!$exists->fetchColumn()) throw new ServiceException('Pertandingan tidak ditemukan di turnamen ini.', 404);
            }
            return $match->id();
        }
        $stmt = $this->pdo->prepare('INSERT INTO tournament_matches (tournament_id,round_name,match_order,team_a_name,team_b_name,score_a,score_b,winner_name,schedule_label,status) VALUES (?,?,?,?,?,?,?,?,?,?) RETURNING id');
        $stmt->execute([
            $match->tournamentId(), $match->roundName(), $match->matchOrder(), $match->teamAName(), $match->teamBName(),
            $match->scoreA(), $match->scoreB(), $match->winnerName(), $match->scheduleLabel(), $match->status(),
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function delete(int $tournamentId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM tournaments WHERE id=?');
        $stmt->execute([$tournamentId]);
        return $stmt->rowCount() > 0;
    }

    private function encodeJson(array $value): ?string
    {
        if ($value === []) return null;
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
