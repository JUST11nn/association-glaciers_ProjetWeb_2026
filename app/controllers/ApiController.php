<?php
final class ApiController {
    public function __construct(private PDO $db) {}
    public function cities(): never { $id=positiveId(post('province_id')); if(!$id) jsonResponse(['erreur'=>'Province invalide.'],400); jsonResponse((new Ville($this->db))->byProvince($id)); }
    public function password(): never { csrf(); $rules=AccountController::passwordRules(post('password')); jsonResponse(['criteria'=>$rules,'valid'=>!in_array(false,$rules,true)]); }
}
