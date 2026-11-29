UPDATE rezervacijos
SET busena = CASE
    WHEN patvirtinimoTerminas > UTC_TIMESTAMP() THEN 'laukiaAdministratoriaus'
    ELSE 'nepatvirtintaLaiku'
END
WHERE busena = 'laukiaPatvirtinimo';

ALTER TABLE rezervacijos
    ALTER COLUMN busena SET DEFAULT 'laukiaAdministratoriaus',
    MODIFY patvirtinimoTerminas DATETIME NULL DEFAULT NULL;
