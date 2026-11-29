ALTER TABLE naudotojai MODIFY role
    ENUM('klientas','kempingoAdministratorius','portaloAdministratorius','maistoTiekejas')
    NOT NULL DEFAULT 'klientas';

ALTER TABLE rezervacijos MODIFY busena
    ENUM('laukiaPatvirtinimo','patvirtinta','nepatvirtintaLaiku','atsaukta','laukiaAdministratoriaus')
    NOT NULL DEFAULT 'laukiaPatvirtinimo';

CREATE TABLE IF NOT EXISTS patiekalai (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tiekejoId BIGINT UNSIGNED NOT NULL,
    pavadinimas VARCHAR(150) NOT NULL,
    kaina DECIMAL(10,2) NOT NULL,
    aktyvus BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (tiekejoId) REFERENCES naudotojai(id),
    CHECK (kaina >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE rezervacijos ADD pageidaujaMaitinimo BOOLEAN NOT NULL DEFAULT FALSE;
