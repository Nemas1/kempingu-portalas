# Kempingų portalas

PHP, MySQL ir paprastas CSS. Paleidimui reikia Docker; Windows sistemoje – paleisto Docker Desktop.

Pirmą kartą nukopijuokite `.env.example` į `.env`: Windows PowerShell komanda `Copy-Item .env.example .env`, Linux komanda `cp .env.example .env`. Vietinis `.env` į GitHub nekeliamas.

Šiame aplanke vykdykite:

```text
docker compose up -d --build
```

Portalas: http://localhost:8080

Pradžios puslapyje rodomas projekto pavadinimas ir autorius. Savo vardą bei pavardę įrašykite `.env` failo eilutėje `APP_AUTHOR="Vardas Pavardė"`. Pakeitę šį nustatymą, vykdykite `docker compose up -d web`.

Duomenų bazės peržiūra per phpMyAdmin: http://localhost:8081. Prisijungimo vardas `stud`, slaptažodis `stud`. Kairėje pasirinkite duomenų bazę `kempingai`, tada lentelę ir skirtuką „Naršyti“. Tai ta pati portalo duomenų bazė.

Laiškų dėžutė pranešimui apie patvirtintą rezervaciją: http://localhost:8025. Laiškai demonstravimui gaunami čia; į tikrą paštą siunčiama nurodžius savo SMTP nustatymus `.env` faile.

Portalo prisijungimai: `user` (klientas), `camp` (kempingo administratorius), `admin` (portalo administratorius). Visų slaptažodis: `stud`. Papildomos paskyros: `user2`, `camp2`. DB naudotojo `stud` ir DB administratoriaus `root` slaptažodis taip pat `stud`.

Portalo administratorius naudotojų sąraše gali keisti paskyrų roles. Kempingus turinčio administratoriaus rolė keičiama tik perdavus jo kempingus kitam administratoriui; sistemoje turi likti aktyvus portalo administratorius.

Portalo administratorius skiltyje „Naudotojai“ rankiniu būdu sukuria maisto tiekėjo paskyrą, parinkdamas rolę „Maisto tiekėjas“. Tiekėjas skiltyje „Mano patiekalai“ tvarko savo sąrašą ir kainas. Klientas rezervuodamas nurodo, ar pageidauja maitinimo. Patiekalų kainos rodomos meniu, o rezervacijoje skaičiuojamos kempingo paslaugos.

Pateiktą rezervaciją jos peržiūros puslapyje patvirtina kempingo administratorius. Klientui tuomet išsiunčiamas informacinis laiškas. Administratorius mato tik jam priskirtus kempingus, jų rezervacijas ir žinutes. Kol laukiama administratoriaus patvirtinimo, pasirinktos vietos laikomos iki atvykimo dienos pabaigos.

| Failas arba aplankas | Paskirtis |
| --- | --- |
| `app/public/index.php` | Užklausos apdorojimas, puslapio parinkimas ir meniu |
| `app/pages/` | Puslapiai ir jų formos, pavadinti pagal paskirtį |
| `app/actions.php` | Formos veiksmo nukreipimas į funkciją |
| `app/actions/` | Paskyrų, kempingų, rezervacijų, žinučių, atsiliepimų ir maitinimo formų veiksmai |
| `app/booking.php` | Vietų skaičiavimas, rezervacijos būsenos ir patvirtinimai |
| `app/mail.php` | Pranešimas apie patvirtintą rezervaciją per PHPMailer |
| `app/config.php` | Sesija, naudotojo teisės, formų laukai ir duomenų tikrinimas |
| `app/database.php` | DB jungtis, SQL užklausos ir transakcijos |
| `app/public/style.css` | Svetainės išvaizda |

`database/schema.sql` aprašo pradines DB lenteles. `database/02-food-and-approval.sql` prideda maitinimą. `database/03-admin-approval.sql` nustato administratoriaus patvirtinimą ir perkelia senas dar galiojančias užklausas į jo rezervacijų sąrašą. `database/seed.php` paleidžiant pritaiko trūkstamus atnaujinimus. Tuščiame tome jis sukuria demonstracinius duomenis.

`docker/web.Dockerfile` paruošia PHP ir Apache. `docker/db.Dockerfile` papildo oficialų MySQL atvaizdą SQL failais ir tikrina DB parengtį. `compose.yaml` sujungia juos su Mailpit ir phpMyAdmin. Vietinius nustatymus galima keisti `.env` faile.

Diegiant šios versijos pakeitimus, vykdykite `docker compose up -d --build`. Esamos rezervacijos ir naudotojai išsaugomi tame pačiame MySQL tome.

Į Linux Mint VM perkelkite šį aplanką ir vykdykite tą pačią komandą. Jei portalą atversite iš kito kompiuterio, `.env` faile pakeiskite `APP_URL` į `http://VM_IP:8080`, kad el. laiškuose būtų tinkamos nuorodos. `APP_AUTHOR` pakeiskite į savo vardą ir pavardę. Pirmam paleidimui reikalingas internetas atvaizdams atsisiųsti.

Sustabdyti: `docker compose stop`. Vėl paleisti: `docker compose up -d`. Duomenys lieka MySQL tome.

Norėdami peržiūrėti duomenų bazę, šiame aplanke atverkite terminalą ir vykdykite:

```text
docker compose exec db mysql -u stud -p kempingai
```

Įveskite DB slaptažodį iš `.env` failo `DB_PASSWORD` eilutės. MySQL lange galima rašyti:

```sql
SHOW TABLES;
SELECT id, vardas, pavarde, role FROM naudotojai;
SELECT * FROM rezervacijos;
```

Išeiti iš MySQL: `exit`.
