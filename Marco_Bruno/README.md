Gestione entità: 
Ai fini della presentazione, si è adottata una gestione ibrida distinguendo le classi attive da quelle che 
sfruttano il concetto di entità. 
Le 4 classes utilizzate come vecchia scuola sono risultato.php, penalità.php e sessione.php. 
Risultato implementa il metodo statico validate () per garantire il rispetto delle regole come i punti negativi
con i setters. 
Penalità assicura sempre che lo scalo dei punti sia sempre > 0 evitando che i punti possano venire "aggiunti"
SessionRepository viene sfruttata dal routercalcolatore.php che usa $sessione->getTipoSessione() per la label "prossima sessione" nel JSON di risposta. Questo caso è stato trattato in modo speciale perché il service ChampionshipCalculator ha bisogno di un oggetto con metodi espliciti, mentre gli altri repository restituiscono dati in formato array associativo per il frontend.

Le classi come Team, Pilota, Round o Championship sono inattive e vengono sfruttate come entità. 
I dati di queste entità passano direttamente dal database al frontend in formato JSON con array associativi PDO::FETCH_ASSOC
Non sono istanziate ad ogni richiesta per massimizzare le prestazioni della Single Page 
Documentano il dominio del problema e sono pronte ad essere "attivate" con logiche di validazione specifiche qualora i requisiti del campionato dovessero evolvere. 


PROPOSITI DI SVILUPPO DEL PROGETTO 
Introdurre un sistema di URL rewriting tramite .htaccess per trasformare gli endpoint attuali (es. router.php?entity=team) in endpoint RESTful standard ( /api/team/)

Validazione Avanzata: Inserire controlli di esistenza preventivi nelle operazioni di UPDATE e DELETE per restituire errori specifici qualora l'utente specifichi un ID non presente nel database

Rendere efficiente il calcolatore.

Implementare la gestione della window.location per mantenere lo stato dell'applicazione (es. il filtro corrente) anche in caso di ricaricamento manuale della pagina da parte dell'utente

Aggiungere un autoloader. I require_once ripetuti nei singoli file sono stati messi solo ai fini didattici
e di esposizione. 


