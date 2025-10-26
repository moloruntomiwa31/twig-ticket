<?php
require_once '../vendor/autoload.php';

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use App\TicketManager;
use App\AuthManager;

session_start();

$loader = new FilesystemLoader('../templates');
$twig = new Environment($loader);

$ticketManager = new TicketManager();
$authManager = new AuthManager();

$route = $_GET['route'] ?? 'home';
$method = $_SERVER['REQUEST_METHOD'];

// Handle POST requests
if ($method === 'POST') {
    switch ($route) {
        case 'login':
            $result = $authManager->login($_POST['email'], $_POST['password']);
            if ($result['success']) {
                $_SESSION['user'] = $result['user'];
                header('Location: ?route=dashboard');
                exit;
            }
            $error = $result['message'];
            break;
        case 'signup':
            $result = $authManager->register($_POST['name'], $_POST['email'], $_POST['password']);
            if ($result['success']) {
                $_SESSION['user'] = $result['user'];
                header('Location: ?route=dashboard');
                exit;
            }
            $error = $result['message'];
            break;
        case 'logout':
            session_destroy();
            header('Location: ?route=home');
            exit;
        case 'tickets/new':
            if (isset($_SESSION['user'])) {
                $ticketManager->create($_POST['title'], $_POST['description'], $_POST['priority'], $_SESSION['user']['id']);
                header('Location: ?route=tickets');
                exit;
            }
            break;
        case 'tickets/edit':
            if (isset($_SESSION['user'])) {
                $ticketManager->update($_POST['id'], $_POST['title'], $_POST['description'], $_POST['priority'], $_POST['status']);
                header('Location: ?route=tickets');
                exit;
            }
            break;
        case 'tickets/delete':
            if (isset($_SESSION['user'])) {
                $ticketManager->delete($_POST['id']);
                header('Location: ?route=tickets');
                exit;
            }
            break;
    }
}

// Route handling
switch ($route) {
    case 'home':
        echo $twig->render('pages/home.twig', ['is_home_page' => true]);
        break;
    case 'login':
        echo $twig->render('pages/login.twig', ['error' => $error ?? null]);
        break;
    case 'signup':
        echo $twig->render('pages/signup.twig', ['error' => $error ?? null]);
        break;
    case 'dashboard':
        if (!isset($_SESSION['user'])) {
            header('Location: ?route=login');
            exit;
        }
        $stats = $ticketManager->getStats($_SESSION['user']['id']);
        echo $twig->render('pages/dashboard.twig', ['user' => $_SESSION['user'], 'stats' => $stats]);
        break;
    case 'tickets':
        if (!isset($_SESSION['user'])) {
            header('Location: ?route=login');
            exit;
        }
        $tickets = $ticketManager->getAll($_SESSION['user']['id']);
        echo $twig->render('pages/tickets.twig', ['user' => $_SESSION['user'], 'tickets' => $tickets]);
        break;
    case 'tickets/new':
        if (!isset($_SESSION['user'])) {
            header('Location: ?route=login');
            exit;
        }
        echo $twig->render('pages/new-ticket.twig', ['user' => $_SESSION['user']]);
        break;
    case 'tickets/edit':
        if (!isset($_SESSION['user'])) {
            header('Location: ?route=login');
            exit;
        }
        $ticket = $ticketManager->getById($_GET['id']);
        echo $twig->render('pages/edit-ticket.twig', ['user' => $_SESSION['user'], 'ticket' => $ticket]);
        break;
    default:
        echo $twig->render('pages/home.twig', ['is_home_page' => true]);
}