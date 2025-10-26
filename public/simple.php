<?php
session_start();

class TicketManager {
    private $dataFile = '../data/tickets.json';
    
    public function __construct() {
        if (!file_exists(dirname($this->dataFile))) {
            mkdir(dirname($this->dataFile), 0777, true);
        }
        if (!file_exists($this->dataFile)) {
            file_put_contents($this->dataFile, json_encode([]));
        }
    }
    
    public function getAll($userId) {
        $tickets = json_decode(file_get_contents($this->dataFile), true) ?: [];
        return array_filter($tickets, function($ticket) use ($userId) { return $ticket['userId'] === $userId; });
    }
    
    public function getById($id) {
        $tickets = json_decode(file_get_contents($this->dataFile), true) ?: [];
        foreach ($tickets as $ticket) {
            if ($ticket['id'] === $id) return $ticket;
        }
        return null;
    }
    
    public function create($title, $description, $priority, $userId) {
        $tickets = json_decode(file_get_contents($this->dataFile), true) ?: [];
        $ticket = [
            'id' => uniqid(),
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'status' => 'open',
            'userId' => $userId,
            'createdAt' => date('Y-m-d H:i:s'),
            'updatedAt' => date('Y-m-d H:i:s')
        ];
        $tickets[] = $ticket;
        file_put_contents($this->dataFile, json_encode($tickets));
        return $ticket;
    }
    
    public function update($id, $title, $description, $priority, $status) {
        $tickets = json_decode(file_get_contents($this->dataFile), true) ?: [];
        foreach ($tickets as &$ticket) {
            if ($ticket['id'] === $id) {
                $ticket['title'] = $title;
                $ticket['description'] = $description;
                $ticket['priority'] = $priority;
                $ticket['status'] = $status;
                $ticket['updatedAt'] = date('Y-m-d H:i:s');
                break;
            }
        }
        file_put_contents($this->dataFile, json_encode($tickets));
    }
    
    public function delete($id) {
        $tickets = json_decode(file_get_contents($this->dataFile), true) ?: [];
        $tickets = array_filter($tickets, function($ticket) use ($id) { return $ticket['id'] !== $id; });
        file_put_contents($this->dataFile, json_encode(array_values($tickets)));
    }
    
    public function getStats($userId) {
        $tickets = $this->getAll($userId);
        return [
            'total' => count($tickets),
            'open' => count(array_filter($tickets, function($t) { return $t['status'] === 'open'; })),
            'inProgress' => count(array_filter($tickets, function($t) { return $t['status'] === 'in-progress'; })),
            'closed' => count(array_filter($tickets, function($t) { return $t['status'] === 'closed'; }))
        ];
    }
}

class AuthManager {
    private $dataFile = '../data/users.json';
    
    public function __construct() {
        if (!file_exists(dirname($this->dataFile))) {
            mkdir(dirname($this->dataFile), 0777, true);
        }
        if (!file_exists($this->dataFile)) {
            file_put_contents($this->dataFile, json_encode([]));
        }
    }
    
    public function register($name, $email, $password) {
        $users = json_decode(file_get_contents($this->dataFile), true) ?: [];
        
        foreach ($users as $user) {
            if ($user['email'] === $email) {
                return ['success' => false, 'message' => 'Email already exists'];
            }
        }
        
        $user = [
            'id' => uniqid(),
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'createdAt' => date('Y-m-d H:i:s')
        ];
        
        $users[] = $user;
        file_put_contents($this->dataFile, json_encode($users));
        
        unset($user['password']);
        return ['success' => true, 'user' => $user];
    }
    
    public function login($email, $password) {
        $users = json_decode(file_get_contents($this->dataFile), true) ?: [];
        
        foreach ($users as $user) {
            if ($user['email'] === $email && password_verify($password, $user['password'])) {
                unset($user['password']);
                return ['success' => true, 'user' => $user];
            }
        }
        
        return ['success' => false, 'message' => 'Invalid credentials'];
    }
}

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

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticketer</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="?route=home" class="text-xl font-bold text-blue-600">Ticketer</a>
                </div>
                <div class="flex items-center space-x-4">
                    <?php if (isset($_SESSION['user'])): ?>
                        <span class="text-gray-700">Hello, <?= htmlspecialchars($_SESSION['user']['name']) ?></span>
                        <a href="?route=dashboard" class="text-blue-600 hover:text-blue-800">Dashboard</a>
                        <a href="?route=tickets" class="text-blue-600 hover:text-blue-800">Tickets</a>
                        <form method="POST" action="?route=logout" class="inline">
                            <button type="submit" class="text-red-600 hover:text-red-800">Logout</button>
                        </form>
                    <?php else: ?>
                        <a href="?route=login" class="text-blue-600 hover:text-blue-800">Login</a>
                        <a href="?route=signup" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Sign Up</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <main>
        <?php
        switch ($route) {
            case 'home':
                ?>
                <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24">
                        <div class="text-center">
                            <h1 class="text-4xl font-bold mb-6">Welcome to Ticketer</h1>
                            <p class="text-xl mb-8">Streamline your support workflow with our powerful ticket management system</p>
                            <div class="space-x-4">
                                <a href="?route=signup" class="bg-white text-blue-600 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100">Get Started</a>
                                <a href="?route=login" class="border border-white text-white px-8 py-3 rounded-lg font-semibold hover:bg-white hover:text-blue-600">Sign In</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
                break;
            case 'login':
                ?>
                <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
                    <div class="max-w-md w-full space-y-8">
                        <div>
                            <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">Sign in to your account</h2>
                        </div>
                        <form class="mt-8 space-y-6" method="POST">
                            <?php if (isset($error)): ?>
                                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded"><?= htmlspecialchars($error) ?></div>
                            <?php endif; ?>
                            <div class="space-y-4">
                                <div>
                                    <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                                    <input id="email" name="email" type="email" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div>
                                    <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                                    <input id="password" name="password" type="password" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                </div>
                            </div>
                            <div>
                                <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">Sign in</button>
                            </div>
                            <div class="text-center">
                                <span class="text-sm text-gray-600">Don't have an account? </span>
                                <a href="?route=signup" class="text-blue-600 hover:text-blue-500">Sign up</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
                break;
            case 'signup':
                ?>
                <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
                    <div class="max-w-md w-full space-y-8">
                        <div>
                            <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">Create your account</h2>
                        </div>
                        <form class="mt-8 space-y-6" method="POST">
                            <?php if (isset($error)): ?>
                                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded"><?= htmlspecialchars($error) ?></div>
                            <?php endif; ?>
                            <div class="space-y-4">
                                <div>
                                    <label for="name" class="block text-sm font-medium text-gray-700">Full Name</label>
                                    <input id="name" name="name" type="text" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div>
                                    <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                                    <input id="email" name="email" type="email" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                </div>
                                <div>
                                    <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                                    <input id="password" name="password" type="password" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                </div>
                            </div>
                            <div>
                                <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">Sign up</button>
                            </div>
                            <div class="text-center">
                                <span class="text-sm text-gray-600">Already have an account? </span>
                                <a href="?route=login" class="text-blue-600 hover:text-blue-500">Sign in</a>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
                break;
            case 'dashboard':
                if (!isset($_SESSION['user'])) {
                    header('Location: ?route=login');
                    exit;
                }
                $stats = $ticketManager->getStats($_SESSION['user']['id']);
                ?>
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                    <div class="mb-8">
                        <h1 class="text-3xl font-bold text-gray-900">Dashboard</h1>
                        <p class="text-gray-600">Welcome back, <?= htmlspecialchars($_SESSION['user']['name']) ?>!</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                        <div class="bg-white p-6 rounded-lg shadow">
                            <div class="flex items-center">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                    </svg>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Total Tickets</p>
                                    <p class="text-2xl font-semibold text-gray-900"><?= $stats['total'] ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-lg shadow">
                            <div class="flex items-center">
                                <div class="p-2 bg-yellow-100 rounded-lg">
                                    <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Open</p>
                                    <p class="text-2xl font-semibold text-gray-900"><?= $stats['open'] ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-lg shadow">
                            <div class="flex items-center">
                                <div class="p-2 bg-blue-100 rounded-lg">
                                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                    </svg>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">In Progress</p>
                                    <p class="text-2xl font-semibold text-gray-900"><?= $stats['inProgress'] ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-lg shadow">
                            <div class="flex items-center">
                                <div class="p-2 bg-green-100 rounded-lg">
                                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600">Closed</p>
                                    <p class="text-2xl font-semibold text-gray-900"><?= $stats['closed'] ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-xl font-semibold mb-4">Quick Actions</h2>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <a href="?route=tickets/new" class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50">
                                <svg class="w-8 h-8 text-blue-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                </svg>
                                <div>
                                    <h3 class="font-medium">Create New Ticket</h3>
                                    <p class="text-sm text-gray-600">Submit a new support request</p>
                                </div>
                            </a>
                            <a href="?route=tickets" class="flex items-center p-4 border border-gray-200 rounded-lg hover:bg-gray-50">
                                <svg class="w-8 h-8 text-green-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                </svg>
                                <div>
                                    <h3 class="font-medium">View All Tickets</h3>
                                    <p class="text-sm text-gray-600">Manage your existing tickets</p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
                <?php
                break;
            case 'tickets':
                if (!isset($_SESSION['user'])) {
                    header('Location: ?route=login');
                    exit;
                }
                $tickets = $ticketManager->getAll($_SESSION['user']['id']);
                ?>
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                    <div class="flex justify-between items-center mb-8">
                        <h1 class="text-3xl font-bold text-gray-900">My Tickets</h1>
                        <a href="?route=tickets/new" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">New Ticket</a>
                    </div>
                    <?php if ($tickets): ?>
                        <div class="grid gap-6">
                            <?php foreach ($tickets as $ticket): ?>
                                <div class="bg-white rounded-lg shadow p-6">
                                    <div class="flex justify-between items-start mb-4">
                                        <div>
                                            <h3 class="text-lg font-semibold text-gray-900"><?= htmlspecialchars($ticket['title']) ?></h3>
                                            <p class="text-gray-600 mt-1"><?= htmlspecialchars($ticket['description']) ?></p>
                                        </div>
                                        <div class="flex space-x-2">
                                            <span class="px-2 py-1 text-xs font-medium rounded-full <?= $ticket['priority'] === 'high' ? 'bg-red-100 text-red-800' : ($ticket['priority'] === 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800') ?>">
                                                <?= ucfirst($ticket['priority']) ?>
                                            </span>
                                            <span class="px-2 py-1 text-xs font-medium rounded-full <?= $ticket['status'] === 'open' ? 'bg-blue-100 text-blue-800' : ($ticket['status'] === 'in-progress' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800') ?>">
                                                <?= ucfirst(str_replace('-', ' ', $ticket['status'])) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex justify-between items-center text-sm text-gray-500">
                                        <span>Created: <?= $ticket['createdAt'] ?></span>
                                        <div class="space-x-2">
                                            <a href="?route=tickets/edit&id=<?= $ticket['id'] ?>" class="text-blue-600 hover:text-blue-800">Edit</a>
                                            <button onclick="confirmDelete('<?= $ticket['id'] ?>')" class="text-red-600 hover:text-red-800">Delete</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-12">
                            <h3 class="mt-2 text-sm font-medium text-gray-900">No tickets</h3>
                            <p class="mt-1 text-sm text-gray-500">Get started by creating a new ticket.</p>
                            <div class="mt-6">
                                <a href="?route=tickets/new" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">New Ticket</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php
                break;
            case 'tickets/new':
                if (!isset($_SESSION['user'])) {
                    header('Location: ?route=login');
                    exit;
                }
                ?>
                <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                    <div class="mb-8">
                        <h1 class="text-3xl font-bold text-gray-900">Create New Ticket</h1>
                        <p class="text-gray-600">Submit a new support request</p>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <form method="POST" class="space-y-6">
                            <div>
                                <label for="title" class="block text-sm font-medium text-gray-700">Title</label>
                                <input type="text" id="title" name="title" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                                <textarea id="description" name="description" rows="4" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"></textarea>
                            </div>
                            <div>
                                <label for="priority" class="block text-sm font-medium text-gray-700">Priority</label>
                                <select id="priority" name="priority" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                            <div class="flex justify-end space-x-4">
                                <a href="?route=tickets" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</a>
                                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Create Ticket</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
                break;
            case 'tickets/edit':
                if (!isset($_SESSION['user'])) {
                    header('Location: ?route=login');
                    exit;
                }
                $ticket = $ticketManager->getById($_GET['id']);
                ?>
                <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                    <div class="mb-8">
                        <h1 class="text-3xl font-bold text-gray-900">Edit Ticket</h1>
                        <p class="text-gray-600">Update ticket details</p>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <form method="POST" class="space-y-6">
                            <input type="hidden" name="id" value="<?= $ticket['id'] ?>">
                            <div>
                                <label for="title" class="block text-sm font-medium text-gray-700">Title</label>
                                <input type="text" id="title" name="title" value="<?= htmlspecialchars($ticket['title']) ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                                <textarea id="description" name="description" rows="4" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?= htmlspecialchars($ticket['description']) ?></textarea>
                            </div>
                            <div>
                                <label for="priority" class="block text-sm font-medium text-gray-700">Priority</label>
                                <select id="priority" name="priority" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                    <option value="low" <?= $ticket['priority'] === 'low' ? 'selected' : '' ?>>Low</option>
                                    <option value="medium" <?= $ticket['priority'] === 'medium' ? 'selected' : '' ?>>Medium</option>
                                    <option value="high" <?= $ticket['priority'] === 'high' ? 'selected' : '' ?>>High</option>
                                </select>
                            </div>
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                                <select id="status" name="status" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                    <option value="open" <?= $ticket['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                                    <option value="in-progress" <?= $ticket['status'] === 'in-progress' ? 'selected' : '' ?>>In Progress</option>
                                    <option value="closed" <?= $ticket['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                                </select>
                            </div>
                            <div class="flex justify-end space-x-4">
                                <a href="?route=tickets" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">Cancel</a>
                                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Update Ticket</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php
                break;
            default:
                header('Location: ?route=home');
        }
        ?>
    </main>

    <script>
        function confirmDelete(id) {
            if (confirm('Are you sure you want to delete this ticket?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '?route=tickets/delete';
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'id';
                input.value = id;
                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>