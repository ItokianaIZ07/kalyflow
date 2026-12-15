<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\OrderModel;
use flight\Engine;
use PDO;

class DashboardController
{
    private Engine $app;
    private PDO $db;

    public function __construct(Engine $app, PDO $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(array $currentUser): void
    {
        $requestedDays = (int) ($_GET['days'] ?? 7);
        $days = in_array($requestedDays, [7, 14, 30], true) ? $requestedDays : 7;
        $stats = (new OrderModel($this->db))->getDashboardStats($days);

        render_page('dashboard/index.php', [
            'title'       => 'Tableau de bord',
            'currentUser' => $currentUser,
            'stats'       => $stats,
            'days'        => $days,
        ]);
    }
}
