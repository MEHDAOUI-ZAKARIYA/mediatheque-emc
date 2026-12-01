<?php

namespace App\Command;

use App\Service\ReservationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:expirer-reservations', description: 'Clôt les mises de côté dépassées (à lancer chaque jour)')]
class ExpirerReservationsCommand extends Command
{
    public function __construct(private readonly ReservationService $reservations)
    {
        parent::__construct();
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(sprintf('%d réservation(s) expirée(s).', $this->reservations->expirer()));

        return Command::SUCCESS;
    }
}
