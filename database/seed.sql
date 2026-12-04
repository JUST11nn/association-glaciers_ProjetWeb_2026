-- Exécuter dans la base association_glaciers, sans effacer les données existantes.
INSERT IGNORE INTO provinces(name,code) VALUES ('Québec','QC'),('Ontario','ON');
INSERT IGNORE INTO cities(province_id,name) SELECT id,'Magog' FROM provinces WHERE code='QC';
INSERT IGNORE INTO cities(province_id,name) SELECT id,'Sherbrooke' FROM provinces WHERE code='QC';
INSERT IGNORE INTO cities(province_id,name) SELECT id,'Ottawa' FROM provinces WHERE code='ON';
INSERT IGNORE INTO cities(province_id,name) SELECT id,'Toronto' FROM provinces WHERE code='ON';
