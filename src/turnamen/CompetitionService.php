<?php

declare(strict_types=1);

namespace MabarLokal\Turnamen;

use MabarLokal\Core\ServiceException;

/** Aturan use-case turnamen; roster behavior is supplied through its interface. */
final class CompetitionService
{
    public function __construct(private TournamentRepository $repository, private RosterRuleProviderInterface $rosterRules) {}

    public function listTournaments(): array
    {
        return $this->repository->all();
    }

    public function getTournament(string $key): array
    {
        $row = $this->repository->find(trim($key));
        if (!$row) throw new ServiceException('Turnamen tidak ditemukan.', 404);
        return $row;
    }

    public function getTournamentDetails(string $key): array
    {
        $event = $this->getTournament($key);
        $event['teams'] = $this->repository->teamsForTournament((int) $event['id']);
        $event['matches'] = $this->repository->matchesForTournament((int) $event['id']);
        return $event;
    }

    public function createTournament(CompetitionEvent $event): int
    {
        return $this->repository->insert($event);
    }

    public function updateTournament(CompetitionEvent $event, int $actorUserId): void
    {
        if ($event->getId() === null) throw new ServiceException('ID turnamen wajib tersedia untuk perubahan.', 422);
        $current = $this->getTournament((string) $event->getId());
        $this->assertOrganizer($current, $actorUserId);
        $this->repository->update($event);
    }

    public function registerTeam(string $key, int $userId, string $name, string $captain, string $contact, string $city, array $roster): int
    {
        $event = $this->getTournament($key);
        $category = strtolower((string) $event['category']);
        $rosterRule = $this->rosterRules->forCategory($category);
        if (strtolower((string) $event['status_type']) !== 'upcoming' || $this->isExpired((string) $event['schedule_text'])) {
            throw new ServiceException('Pendaftaran turnamen ini sudah ditutup atau telah melewati jadwal pelaksanaan.', 409);
        }
        if ($event['creator_user_id'] !== null && (int) $event['creator_user_id'] === $userId) {
            throw new ServiceException('Penyelenggara tidak dapat mendaftar sebagai peserta di turnamennya sendiri.', 422);
        }
        $cleanRoster = $rosterRule->validate((string) $event['game'], $roster);
        return $this->repository->insertTeam(new TournamentTeam((int) $event['id'], $userId, $name, $captain, $contact, $city, $cleanRoster));
    }

    public function cancelRegistration(string $key, int $userId): void
    {
        $event = $this->getTournament($key);
        if (!$this->repository->cancelTeamRegistration((int) $event['id'], $userId)) {
            throw new ServiceException('Pendaftaran tim tidak ditemukan.', 404);
        }
    }

    public function verifyTeam(string $key, int $teamId, int $actorUserId, bool $accepted): string
    {
        $event = $this->getTournament($key);
        $this->assertOrganizer($event, $actorUserId);
        return $this->repository->setTeamVerification((int) $event['id'], $teamId, $accepted, (int) $event['max_teams']);
    }

    public function saveMatch(string $key, int $actorUserId, TournamentMatch $match): int
    {
        $event = $this->getTournament($key);
        $this->assertOrganizer($event, $actorUserId);
        if ((int) $event['id'] !== $match->tournamentId()) {
            throw new ServiceException('Pertandingan tidak sesuai dengan turnamen.', 422);
        }
        return $this->repository->saveMatch($match);
    }

    public function deleteTournament(string $key, int $actorUserId): void
    {
        $event = $this->getTournament($key);
        $this->assertOrganizer($event, $actorUserId);
        $this->repository->delete((int) $event['id']);
    }

    private function assertOrganizer(array $event, int $actorUserId): void
    {
        if ($event['creator_user_id'] === null || (int) $event['creator_user_id'] !== $actorUserId) {
            throw new ServiceException('Hanya penyelenggara turnamen yang dapat melakukan tindakan ini.', 403);
        }
    }

    private function isExpired(string $schedule): bool
    {
        preg_match_all('/\b(\d{4})-(\d{2})-(\d{2})\b/', $schedule, $isoMatches, PREG_SET_ORDER);
        preg_match_all('/\b(\d{1,2})\/(\d{1,2})\/(\d{2,4})\b/', $schedule, $dmyMatches, PREG_SET_ORDER);
        $timestamps = [];
        foreach ($isoMatches as $match) {
            $date = sprintf('%04d-%02d-%02d 23:59:59', $match[1], $match[2], $match[3]);
            $time = strtotime($date);
            if ($time !== false) $timestamps[] = $time;
        }
        foreach ($dmyMatches as $match) {
            $year = (int) $match[3];
            if ($year < 100) $year += 2000;
            if (!checkdate((int) $match[2], (int) $match[1], $year)) continue;
            $time = strtotime(sprintf('%04d-%02d-%02d 23:59:59', $year, $match[2], $match[1]));
            if ($time !== false) $timestamps[] = $time;
        }
        return $timestamps !== [] && time() > max($timestamps);
    }
}
