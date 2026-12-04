<?php
final class Utilisateur {
    public function __construct(private PDO $db) {}
    public function findByEmail(string $email): ?array { $q=$this->db->prepare('SELECT id,email,password_hash,role FROM users WHERE email=?'); $q->execute([$email]); return $q->fetch() ?: null; }
    public function create(string $first,string $last,string $email,string $password): int { $q=$this->db->prepare("INSERT INTO users(first_name,last_name,email,password_hash,role) VALUES(?,?,?,?,'customer')"); $q->execute([$first,$last,$email,password_hash($password,PASSWORD_DEFAULT)]); return (int)$this->db->lastInsertId(); }
    public function update(int $id,array $v): void { $q=$this->db->prepare("UPDATE users SET first_name=?,last_name=?,email=? WHERE id=? AND role='customer'"); $q->execute([$v['first_name'],$v['last_name'],$v['email'],$id]); }
}
