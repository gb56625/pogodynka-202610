<?php

namespace App\Command;

use App\Repository\LocationRepository;
use App\Service\WeatherUtil;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'weather:location',
    description: 'Wyświetla prognozę pogody dla lokalizacji'
)]
class WeatherLocationCommand
{
    public function __construct(
        private readonly LocationRepository $locationRepository,
        private readonly WeatherUtil $weatherUtil
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Location ID')]
        int $id
    ): int {
        $location = $this->locationRepository->find($id);

        if ($location === null) {
            $io->error("Nie znaleziono lokalizacji o ID: $id");
            return Command::FAILURE;
        }

        $measurements = $this->weatherUtil->getWeatherForLocation($location);

        $io->writeln(sprintf(
            'Location: %s',
            $location->getCity()
        ));

        $rows = [];

        foreach ($measurements as $measurement) {
            $rows[] = [
                $measurement->getDate()?->format('Y-m-d') ?? '-',
                $measurement->getCelsius(),
            ];
        }

        $io->table(['Date', 'Temperature'], $rows);

        if (empty($rows)) {
            $io->warning('Brak przyszłych pomiarów dla tej lokalizacji.');
        }

        return Command::SUCCESS;
    }
}
