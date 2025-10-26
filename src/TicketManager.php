<?php
namespace App;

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