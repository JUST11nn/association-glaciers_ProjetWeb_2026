<label>Prénom<input name="first_name" required maxlength="100" autocomplete="given-name" value="<?=e($values['first_name']??'')?>"></label>
<label>Nom<input name="last_name" required maxlength="100" autocomplete="family-name" value="<?=e($values['last_name']??'')?>"></label>
<label>Courriel<input type="email" name="email" required maxlength="255" autocomplete="email" value="<?=e($values['email']??'')?>"></label>
