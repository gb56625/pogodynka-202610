<?php

namespace App\Command;

use App\Service\WeatherUtil;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'weather:city',
    description: 'Wyświetla prognozę na podstawie kraju i miasta'
)]
class WeatherCityCommand
{
    public function __construct(
        private readonly WeatherUtil $weatherUtil
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Country code')]
        string $countryCode,
        #[Argument(description: 'City name')]
        string $city
    ): int {
        try {
            $measurements = $this->weatherUtil
                ->getWeatherForCountryAndCity($countryCode, $city);

        } catch (\RuntimeException $exception) {
            $io->error($exception->getMessage());
            return Command::FAILURE;
        }

        $io->writeln(sprintf(
            'Location: %s (%s)',
            $city,
            strtoupper($countryCode)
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
            $io->warning('Brak przyszłych pomiarów.');
        }

        return Command::SUCCESS;
    }
}
