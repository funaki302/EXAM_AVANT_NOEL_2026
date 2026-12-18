PRAGMA foreign_keys = ON;

CREATE TRIGGER IF NOT EXISTS pas_de_chevauchement
BEFORE INSERT ON reservation
WHEN NEW.statut = 'CONFIRMEE' AND EXISTS (
  SELECT 1
  FROM reservation
  WHERE id_bungalow = NEW.id_bungalow
    AND statut = 'CONFIRMEE'
    AND arrivee < NEW.depart
    AND depart > NEW.arrivee
)
BEGIN
  SELECT RAISE(ABORT, 'CHEVAUCHEMENT');
END;

CREATE TRIGGER IF NOT EXISTS pas_de_chevauchement_maj
BEFORE UPDATE OF id_bungalow, arrivee, depart, statut ON reservation
WHEN NEW.statut = 'CONFIRMEE' AND EXISTS (
  SELECT 1
  FROM reservation
  WHERE id <> OLD.id
    AND id_bungalow = NEW.id_bungalow
    AND statut = 'CONFIRMEE'
    AND arrivee < NEW.depart
    AND depart > NEW.arrivee
)
BEGIN
  SELECT RAISE(ABORT, 'CHEVAUCHEMENT');
END;

-- Test 1 : doit passer (Vanille 2, août 2027, libre dans seed.sql)
INSERT INTO reservation (
  id_bungalow, nom_client, email, arrivee, depart,
  adultes, enfants, statut, net, taxe, verse, cree_le
) VALUES (
  2, 'Test Trigger 1', 't1@exemple.mg', '2027-08-10', '2027-08-15',
  2, 0, 'CONFIRMEE', 1458000, 20000, 438000, '2026-12-18'
);

-- Test 2 : doit échouer avec CHEVAUCHEMENT
INSERT INTO reservation (
  id_bungalow, nom_client, email, arrivee, depart,
  adultes, enfants, statut, net, taxe, verse, cree_le
) VALUES (
  2, 'Test Trigger 2', 't2@exemple.mg', '2027-08-12', '2027-08-16',
  2, 0, 'CONFIRMEE', 1458000, 20000, 438000, '2026-12-18'
);