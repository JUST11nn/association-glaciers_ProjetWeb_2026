<?php
final class Ville {
    public function __construct(private PDO $db) {}
    public function byProvince(int $id): array { $q=$this->db->prepare('SELECT id,name FROM cities WHERE province_id=? ORDER BY name'); $q->execute([$id]); return $q->fetchAll(); }
    public function belongsTo(int $city,int $province): bool { $q=$this->db->prepare('SELECT id FROM cities WHERE id=? AND province_id=?'); $q->execute([$city,$province]); return (bool)$q->fetchColumn(); }
}
