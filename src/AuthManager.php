<?php
namespace App;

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
        $user = null;
        foreach ($users as $u) {
            if ($u['email'] === $email) {
                $user = $u;
                break;
            }
        }
        
        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }
        
        unset($user['password']);
        return ['success' => true, 'user' => $user];
    }
}