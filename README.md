# FakeQuest – Editor d’històries interactives amb integració amb WordPress

Aplicació web per a la creació d’històries interactives amb integració amb WordPress per a la publicació de contingut.

---

## Context del projecte

Aquest projecte s’ha desenvolupat en el marc d’un **Treball Final de Grau (TFG)** en l’àmbit del desenvolupament web.
L’objectiu principal és dissenyar i implementar una eina que permeti crear històries interactives amb una estructura narrativa coherent i facilitar-ne la publicació mitjançant la integració amb WordPress.

El projecte posa l’èmfasi en la creació d'un producte digital amb un disseny fàcil d'entendre on l’objectiu és garantir una experiència clara, comprensible i fàcil d’utilitzar. La solució es concep com un producte orientat a facilitar la creació de contingut sense requerir coneixements tècnics avançats.

---

## Funcionalitats principals

* Sistema d’autenticació i gestió d’usuaris
* Creació i edició d’històries estructurades en dilemes i desenllaços
* Validació de les històries abans de la publicació
* Integració amb WordPress per a la publicació

---

## Editor d’històries

L’editor d’històries està dissenyat per facilitar la creació d'històries interactives de manera guiada i entenedora, sense requerir coneixements tècnics. El procés de creació es basa en una estructura clara i visual que permet a l’usuari entendre en tot moment què està construint.

En primer lloc, l’editor inclou un conjunt de **camps informatius generals** que defineixen la història:

* nom o títol de la història,
* descripció breu,
* imatge principal, que actua com a element visual de referència.

A continuació, la història es construeix a partir de **dilemes**, que representen les situacions narratives principals. Cada dilema disposa del seu propi contingut i inclou diverses **opcions de resposta**, presentades en forma de botons. Aquestes opcions permeten definir com continua la història en funció de la decisió presa.

Les opcions poden conduir a:

* un altre **dilema**, o bé
* un **desenllaç**, que representa un final possible de la història.

Tot el procés es realitza de manera intuïtiva, amb blocs que es poden afegir, eliminar o modificar directament des de la interfície. 

---

## Integració amb WordPress

La publicació de les històries es realitza mitjançant un client PHP que comunica l’aplicació amb un plugin per a WordPress.

Fitxer clau:

* `wp_client.php`: responsable de gestionar la comunicació amb WordPress i la publicació del contingut.

---

## Estructura del projecte

L’aplicació segueix una estructura modular que separa clarament les responsabilitats i facilita el manteniment i l’escalabilitat del codi:

```
/config              → Configuració (app, db, mail, wp)
/database            → Estructura de la base de dades
/lib                 → Llibreries i serveis (PHPMailer, mailer, wp_client, upload...)
/public
  /pages             → Pàgines i templates (dashboard, editor, compte, suport...)
  /api               → Endpoints (publish)
  /assets            → CSS/JS/imatges

```
---
## Requisits del sistema

Per executar el projecte és necessari disposar de:

- PHP 8 o superior
- MySQL o MariaDB
- Servidor web (Apache o equivalent)
- Instal·lació independent de WordPress per a la publicació de contingut

---
## Instal·lació

El projecte està pensat per executar-se en un entorn amb servidor web que permeti l’ús de PHP i una base de dades MySQL per a la creació i edició d’històries. A més, requereix una instal·lació independent de WordPress, necessària per habilitar la publicació del contingut mitjançant el plugin desenvolupat en el marc del projecte.

1. Clonar el repositori
2. Crear una base de dades MySQL buida.
3. Importar l’estructura de la base de dades utilitzant el fitxer: `database/schema.sql`.
Aquest fitxer conté únicament l’estructura de les taules necessàries per al funcionament de l’aplicació (sense dades).
4. Configurar els fitxers de configuració del directori `/config` amb:
  - les dades de connexió a la base de dades
  - la configuració del servidor de correu
  - la configuració d'integració amb WordPress
5. Executar el projecte en un servidor web amb suport PHP.

---

## Seguretat i gestió d’informació sensible

Per motius de seguretat i bones pràctiques professionals, **el codi entregat no inclou informació sensible real**.

Les credencials de base de dades, secrets de WordPress i altres valors crítics han estat substituïts per **valors d’exemple**. Aquesta decisió és intencionada i respon a criteris de seguretat, fins i tot en un context acadèmic.

---

## Notes finals

Aquest projecte té una finalitat acadèmica. Algunes funcionalitats s’han concebut com a base per a millores futures, especialment en aspectes d’escalabilitat, seguretat avançada i gestió de contingut.