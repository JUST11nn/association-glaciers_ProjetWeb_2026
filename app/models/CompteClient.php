<?php
final class CompteClient {
    public function __construct(private PDO $db) {}
    public function inscrire(array $v,string $password): void {
        $this->transaction(function() use($v,$password) {
            $id=(new Utilisateur($this->db))->create($v['first_name'],$v['last_name'],$v['email'],$password);
            $q=$this->db->prepare('INSERT INTO customer_profiles(user_id,city_id) VALUES(?,?)'); $q->execute([$id,$v['city_id']]);
        });
    }
    public function profile(int $id): ?array {
        $q=$this->db->prepare("SELECT u.first_name,u.last_name,u.email,p.phone,p.address,p.birth_date,p.postal_code,p.city_id,c.province_id,c.name AS city_name,pr.name AS province_name FROM users u JOIN customer_profiles p ON p.user_id=u.id JOIN cities c ON c.id=p.city_id JOIN provinces pr ON pr.id=c.province_id WHERE u.id=? AND u.role='customer'"); $q->execute([$id]); return $q->fetch() ?: null;
    }
    public function update(int $id,array $v): void {
        $this->transaction(function() use($id,$v) {
            (new Utilisateur($this->db))->update($id,$v);
            $q=$this->db->prepare('UPDATE customer_profiles SET phone=?,address=?,birth_date=?,city_id=?,postal_code=? WHERE user_id=?');
            $q->execute([$v['phone']?:null,$v['address']?:null,$v['birth_date']?:null,$v['city_id'],$v['postal_code']?:null,$id]);
        });
    }
    private function transaction(callable $operation): void {
        $this->db->beginTransaction();
        try { $operation(); $this->db->commit(); }
        catch(Throwable $e) { if($this->db->inTransaction()) $this->db->rollBack(); if($e instanceof PDOException && ($e->errorInfo[1]??null)==1062) throw new DomainException('Ce courriel est déjà utilisé.'); throw $e; }
    }
}
