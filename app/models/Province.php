<?php
final class Province {
    public function __construct(private PDO $db) {}
    public function all(): array { $q=$this->db->prepare('SELECT id,name FROM provinces ORDER BY name'); $q->execute(); return $q->fetchAll(); }
}
