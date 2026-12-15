<?php

declare(strict_types=1);

namespace App\Controller;

use App\Models\Commande;
use App\Models\PreferenceUtilisateur;
use App\Models\Produit;
use App\Support\Auth;
use DateTimeImmutable;
use DateInterval;

class DashboardController
{
    private const DEFAULT_PERIOD = '7j';
    private const MAX_RANGE_DAYS = 366;

    /** @var array<int, string> */
    private const MONTHS = [
        1 => 'janvier',
        2 => 'février',
        3 => 'mars',
        4 => 'avril',
        5 => 'mai',
        6 => 'juin',
        7 => 'juillet',
        8 => 'août',
        9 => 'septembre',
        10 => 'octobre',
        11 => 'novembre',
        12 => 'décembre',
    ];

    /** @var array<int, string> */
    private const MONTH_ABBREVIATIONS = [
        1 => 'janv.',
        2 => 'févr.',
        3 => 'mars',
        4 => 'avr.',
        5 => 'mai',
        6 => 'juin',
        7 => 'juil.',
        8 => 'août',
        9 => 'sept.',
        10 => 'oct.',
        11 => 'nov.',
        12 => 'déc.',
    ];

    private Commande $commandes;
    private Produit $produits;
    private PreferenceUtilisateur $preferences;

    public function __construct()
    {
        $this->commandes = new Commande();
        $this->produits = new Produit();
        $this->preferences = new PreferenceUtilisateur();
    }

    public function index(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');

        $query = \Flight::request()->query;
        $errors = [];

        $period = trim((string) ($query->periode ?? self::DEFAULT_PERIOD));
        if (!\in_array($period, ['aujourdhui', '7j', '30j', 'mois', 'personnalise'], true)) {
            $errors[] = 'La période sélectionnée est invalide.';
            $period = self::DEFAULT_PERIOD;
        }

        $today = new DateTimeImmutable('today');
        [$from, $to] = $this->resolvePeriod($period, $query, $today, $errors);

        $dateFrom = $from->format('Y-m-d');
        $dateTo = $to->format('Y-m-d');

        $userId = (int) Auth::id();
        $role = (string) Auth::role();

        $summary = $this->commandes->dashboardSummary($userId, $role, $dateFrom, $dateTo);
        $todaySummary = $this->commandes->dashboardSummary(
            $userId,
            $role,
            $today->format('Y-m-d'),
            $today->format('Y-m-d')
        );
        $dailyRows = $this->commandes->dashboardDailySeries($userId, $role, $dateFrom, $dateTo);
        $chart = $this->buildChart($from, $to, $dailyRows);
        $lowStockCount = $this->produits->countLowStock();
        $overdueOrdersCount = $this->commandes->countOverdue();

        \Flight::json([
            'periode' => [
                'code' => $period,
                'du' => $dateFrom,
                'au' => $dateTo,
                'libelle' => $this->formatPeriodLabel($from, $to),
            ],
            'aujourdhui' => [
                'commandes' => $todaySummary['orders_count'],
                'chiffre_affaires_livre' => $todaySummary['delivered_net'],
            ],
            'periode_stats' => $summary,
            'alertes' => [
                'stock_bas' => [
                    'nombre' => $lowStockCount,
                    'seuil' => 'propre_a_chaque_produit',
                    'lien' => '/produits?stock_bas=1',
                ],
                'commandes_en_retard' => [
                    'nombre' => $overdueOrdersCount,
                    'critere' => 'statut_brouillon_ou_valide_depuis_plus_de_7_jours',
                    'lien' => '/commandes?retard=1',
                ],
            ],
            'graphique' => $chart,
            'erreurs' => $errors,
        ]);
    }

    public function dailyOrders(): void
    {
        Auth::requireRole('ADMINISTRATEUR', 'GESTIONNAIRE');

        $query = \Flight::request()->query;
        $errors = [];
        $today = new DateTimeImmutable('today');
        $periodValue = $query['periode'] ?? 'aujourdhui';
        $period = \is_string($periodValue) ? trim($periodValue) : '';
        $validPeriods = ['aujourdhui' => true, '7j' => true, '30j' => true, 'mois' => true, 'personnalise' => true];
        if (!isset($validPeriods[$period])) {
            $errors[] = 'La période sélectionnée est invalide.';
            $period = 'aujourdhui';
        }

        $dateFrom = $query['du'] ?? '';
        $dateTo = $query['au'] ?? '';
        if ($period === 'personnalise' && (!\is_string($dateFrom) || !\is_string($dateTo))) {
            $errors[] = 'Les dates de la période personnalisée sont invalides.';
            $period = 'aujourdhui';
            [$from, $to] = [$today, $today];
        } else {
            [$from, $to] = $this->resolvePeriod($period, $query, $today, $errors);
            if ($period === 'personnalise' && $errors !== []) {
                $period = 'aujourdhui';
                $from = $today;
                $to = $today;
            }
        }

        $userId = (int) Auth::id();
        $role = (string) Auth::role();
        $language = $this->preferences->languageForUser($userId);
        $todaySummary = $this->commandes->dashboardSummary(
            $userId,
            $role,
            $today->format('Y-m-d'),
            $today->format('Y-m-d')
        );
        $periodSummary = $this->commandes->dashboardSummary(
            $userId,
            $role,
            $from->format('Y-m-d'),
            $to->format('Y-m-d')
        );
        $dailyRows = $this->commandes->dashboardDailySeries(
            $userId,
            $role,
            $from->format('Y-m-d'),
            $to->format('Y-m-d')
        );
        $chart = $this->buildChart($from, $to, $dailyRows, $language);
        $chartMaxRevenue = max(array_column($chart['buckets'], 'revenue'));
        $lowStockCount = $this->produits->countLowStock();
        $overdueOrdersCount = $this->commandes->countOverdue();

        \Flight::render('dashboard/daily-orders.php', [
            'ordersCount' => $todaySummary['orders_count'],
            'deliveredRevenue' => $periodSummary['delivered_net'],
            'pendingOrdersCount' => $periodSummary['pending_count'],
            'todayLabel' => $today->format('d/m/Y'),
            'periodCode' => $period,
            'periodLabel' => $this->formatPeriodLabel($from, $to, $language),
            'chart' => $chart,
            'chartMaxRevenue' => $chartMaxRevenue,
            'lowStockCount' => $lowStockCount,
            'overdueOrdersCount' => $overdueOrdersCount,
            'language' => $language,
            'dateFrom' => $period === 'personnalise' ? $dateFrom : '',
            'dateTo' => $period === 'personnalise' ? $dateTo : '',
            'errors' => $errors,
        ]);
    }

    /**
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
     */
    private function resolvePeriod(
        string $period,
        mixed $query,
        DateTimeImmutable $today,
        array &$errors
    ): array {
        switch ($period) {
            case 'aujourdhui':
                return [$today, $today];
            case '30j':
                return [$today->modify('-29 days'), $today];
            case 'mois':
                return [$today->modify('first day of this month'), $today];
            case 'personnalise':
                $from = $this->parseDate((string) ($query->du ?? ''), 'date de début', $errors);
                $to = $this->parseDate((string) ($query->au ?? ''), 'date de fin', $errors);

                if ($from === null || $to === null) {
                    return [$today->modify('-6 days'), $today];
                }
                if ($from > $to) {
                    $errors[] = 'La date de début doit précéder la date de fin.';
                    return [$today->modify('-6 days'), $today];
                }
                if ((int) $from->diff($to)->days > self::MAX_RANGE_DAYS) {
                    $errors[] = 'La période ne peut pas dépasser ' . self::MAX_RANGE_DAYS . ' jours.';
                    return [$today->modify('-6 days'), $today];
                }

                return [$from, $to];
            case '7j':
            default:
                return [$today->modify('-6 days'), $today];
        }
    }

    private function parseDate(string $value, string $label, array &$errors): ?DateTimeImmutable
    {
        $value = trim($value);
        if ($value === '') {
            $errors[] = 'La ' . $label . ' est obligatoire.';
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || $date->format('Y-m-d') !== $value
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
        ) {
            $errors[] = 'La ' . $label . ' est invalide.';
            return null;
        }

        return $date;
    }

    /**
     * Construit une série continue (jours sans commande inclus) et regroupe
     * les données selon la taille de la période : jour, semaine ou mois.
     *
     * @param array<string, array{orders: int, revenue: string, pending: int}> $dailyRows
     * @return array{
     *     granularity: string,
     *     granularityLabel: string,
     *     buckets: array<int, array{label: string, tooltip: string, revenue: float, orders: int}>
     * }
     */
    private function buildChart(
        DateTimeImmutable $from,
        DateTimeImmutable $to,
        array $dailyRows,
        string $language = 'fr'
    ): array
    {
        $dayCount = (int) $from->diff($to)->days + 1;
        if ($dayCount <= 31) {
            $granularity = 'jour';
        } elseif ($dayCount <= 120) {
            $granularity = 'semaine';
        } else {
            $granularity = 'mois';
        }

        $buckets = [];
        $cursor = $from->setTime(0, 0);
        $last = $to->setTime(0, 0);

        while ($cursor <= $last) {
            $key = $this->bucketKey($cursor, $granularity);
            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'label' => $this->bucketLabel($cursor, $granularity, $language),
                    'tooltip' => $this->bucketTooltip($cursor, $granularity, $language),
                    'revenue' => 0.0,
                    'orders' => 0,
                ];
            }

            $dayKey = $cursor->format('Y-m-d');
            if (isset($dailyRows[$dayKey])) {
                $buckets[$key]['revenue'] += (float) $dailyRows[$dayKey]['revenue'];
                $buckets[$key]['orders'] += $dailyRows[$dayKey]['orders'];
            }

            $cursor = $cursor->add(new DateInterval('P1D'));
        }

        ksort($buckets);

        return [
            'granularity' => $granularity,
            'granularityLabel' => $language === 'en'
                ? match ($granularity) {
                    'semaine' => 'per week',
                    'mois' => 'per month',
                    default => 'per day',
                }
                : match ($granularity) {
                    'semaine' => 'par semaine',
                    'mois' => 'par mois',
                    default => 'par jour',
                },
            'buckets' => array_values($buckets),
        ];
    }

    private function bucketKey(DateTimeImmutable $day, string $granularity): string
    {
        if ($granularity === 'semaine') {
            $weekday = (int) $day->format('N');
            return $day->modify('-' . ($weekday - 1) . ' days')->format('Y-m-d');
        }
        if ($granularity === 'mois') {
            return $day->format('Y-m-01');
        }

        return $day->format('Y-m-d');
    }

    private function bucketLabel(DateTimeImmutable $day, string $granularity, string $language): string
    {
        if ($language === 'en') {
            if ($granularity === 'semaine') {
                return 'W' . $day->format('W') . ' · ' . $day->format('M j');
            }
            if ($granularity === 'mois') {
                return $day->format('M Y');
            }

            return $day->format('M j');
        }
        if ($granularity === 'semaine') {
            return 'S' . $day->format('W') . ' · ' . $day->format('d/m');
        }
        if ($granularity === 'mois') {
            return self::MONTH_ABBREVIATIONS[(int) $day->format('n')] . ' ' . $day->format('Y');
        }

        return $day->format('d/m');
    }

    private function bucketTooltip(DateTimeImmutable $day, string $granularity, string $language): string
    {
        if ($language === 'en') {
            if ($granularity === 'semaine') {
                return 'Week of ' . $day->format('M j, Y');
            }
            if ($granularity === 'mois') {
                return $day->format('F Y');
            }

            return $day->format('F j, Y');
        }
        if ($granularity === 'semaine') {
            return 'Semaine du ' . $day->format('d/m/Y');
        }
        if ($granularity === 'mois') {
            return ucfirst(self::MONTHS[(int) $day->format('n')]) . ' ' . $day->format('Y');
        }

        return $day->format('d/m/Y');
    }

    private function formatPeriodLabel(
        DateTimeImmutable $from,
        DateTimeImmutable $to,
        string $language = 'fr'
    ): string
    {
        if ($language === 'en') {
            if ($from->format('Y-m-d') === $to->format('Y-m-d')) {
                return 'on ' . $from->format('M j, Y');
            }

            return 'from ' . $from->format('M j, Y') . ' to ' . $to->format('M j, Y');
        }
        if ($from->format('Y-m-d') === $to->format('Y-m-d')) {
            return 'le ' . $from->format('d/m/Y');
        }

        return 'du ' . $from->format('d/m/Y') . ' au ' . $to->format('d/m/Y');
    }
}
