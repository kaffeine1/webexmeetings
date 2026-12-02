# Webinar Webex: prima fase

In creazione si sceglie tra Riunione e Webinar. Le aule gia presenti
restano riunioni e non vengono rischedulate. Webex non permette di
convertire il tipo dopo la creazione.

Per usare Webinar serve una licenza Webex Webinars. Nelle impostazioni
generali del plugin, indicare l'ID di un modello approvato e disponibile
all'account che pianifica, oppure lasciare l'ID vuoto e attivare
**Consenti il modello webinar predefinito di Webex**. Un ID configurato
ha la precedenza. Se non e stata fatta nessuna scelta, Faddy non crea
il webinar e non ripiega su una riunione. La scelta vale solo per le
nuove aule.
La configurazione inviata richiede un webinar interattivo, senza
registrazione automatica, ingresso prima dell'host o co-organizzatori
assegnati automaticamente. Non crea ricorrenze, non invia inviti e non
cambia il metodo di autenticazione o i ruoli esistenti.

## Modulo dell'attivita Webex

La sezione omonima nelle impostazioni del plugin vale per una sola
istanza. Il layout resta invariato finche non si attivano le opzioni.

- Tipo predefinito: per GSE scegliere **Webinar**, dopo avere configurato
  l'ID del modello o consentito quello predefinito di Webex. Riunione
  resta selezionabile. Senza una configurazione valida il modulo
  propone Riunione, e il tipo gia salvato non cambia.
- **Nascondi la voce Riunione ricorrente** impedisce anche la creazione
  di nuove serie. Le serie esistenti non cambiano.
- **Nascondi il campo Password** lascia a Webex la password delle nuove
  aule, non modifica quella esistente e non cambia la sala d'attesa.
- **Nascondi la voce Traccia presenze** e **Nascondi la voce Durata
  minima** usano i default solo per le nuove aule. Per GSE impostare
  Traccia presenze = Si e Durata minima = Nessuna. Cambiare la durata
  non aggiunge una soglia nel calcolo delle presenze.

## Avvio da Faddy

Dopo l'aggiornamento assegnare al ruolo **Faddy Manager**, nei contesti
previsti, il permesso **Avviare webinar come organizzatore**
(`mod/webexmeetings:startwebinar`). Il permesso non e assegnato per
archetipo: anche alcuni ruoli di corso usano l'archetipo Manager.
Restano necessari i permessi di avvio, visualizzazione e gestione
dell'aula. Non cambia la gestione delle impostazioni del sito,
di OAuth o dei coorganizzatori nominativi.

Il pulsante si attiva nell'orario previsto del webinar. Il collegamento
OAuth del sito deve identificare un organizzatore o coorganizzatore
riconosciuto da Webex: l'avvio dei webinar non usa l'email host di
sostituzione. Se Webex non restituisce un link di avvio, Faddy non
usa il link dei partecipanti al suo posto.

## Relatori e coordinatori dagli incarichi

Gli incarichi del corso diventano ruoli del webinar Webex secondo
l'impostazione **Ruoli dei webinar dagli incarichi di corso**. Valori
predefiniti: Relatore (`presenter`), Responsabile di Progetto
(`sailforprojectlead`) e Regia (`sailforregia`) come relatori (panelist);
Supporto Tecnico (`sailfortechsupport`) come coordinatore (cohost).
Studenti e altri ruoli non vengono invitati.

- Contano solo gli utenti attivi con email valida, con il ruolo nel
  contesto del corso. Con piu incarichi vale il ruolo piu alto; piu
  account con la stessa email ricevono un solo invito.
- Faddy aggiorna Webex quando un incarico viene assegnato o tolto, quando
  si crea o modifica il webinar e comunque ogni 15 minuti. Dall'orario di
  inizio non cambia piu nulla.
- Webex non invia email: i promemoria restano a Sailfor.
- Faddy modifica o rimuove solo gli inviti che ha creato. Un invito
  aggiunto a mano su Webex con la stessa email di un incaricato viene preso
  in carico; gli altri inviti manuali restano come sono.
- Nella pagina dell'attivita chi gestisce la riunione vede relatori,
  coordinatori e stato. "Webex non ha accettato il ruolo di coordinatore"
  indica un account senza privilegi di organizzatore sul sito Webex: va
  sistemato su Webex o assegnato a mano prima della diretta.
- Ogni modifica genera l'evento "Ruolo del webinar Webex sincronizzato"
  nei log.

## Da verificare con GSE

- Con l'account che pianifica, verificare il modello nelle API e nella
  scheda del webinar creato. Provare microfono, webcam, condivisione,
  reazioni, alzata di mano e chat da un account partecipante. La richiesta
  API non prova che il sito applichi tutti i vincoli.
- Provare apertura, sessione pratica, attesa e slide sul sito Webex
  effettivo. Restano gestite dal team Webex. Verificare chat e report
  dopo una registrazione avviata manualmente.
- Distinguere panelist (Relatore, Responsabile di Progetto e Regia) da
  cohost. Concordare chi e il Coordinatore e se al Supporto Tecnico
  basti il ruolo cohost. Verificare account nominativi e requisiti del
  sito per i relatori esterni. Nessun ruolo di back office deve dare
  privilegi Webex. Il pulsante Faddy che usa l'identita condivisa
  dell'organizzatore non si applica ai webinar; per ora avviare da Webex.
- Verificare accesso degli iscritti, eventuale registrazione Webex,
  visibilita nel pannello dell'account che pianifica e del team di
  supporto, e tracciamento presenze. Non estendere il collaudo a corsi
  reali finche questi controlli non sono chiusi.

[Guida API Webinar](https://developer.webex.com/meeting/docs/api/guides/webinar-guide)
e [modelli Webex](https://help.webex.com/article/imalv7).

## Presenze e account tecnico

Configurare **ID utente dell'organizzatore Webex condiviso** soltanto
con un account Moodle dedicato, associato all'identita che Webex
restituisce per l'avvio tecnico. Non scegliere un account nominativo:
Webex non permette di distinguere in modo affidabile due ingressi
rendicontati con la stessa identita. Il valore 0 non esclude nessuno.

Il report Faddy mostra gli incarichi sul corso e gli eventuali ruoli
multipli. L'account dedicato compare come Webex User: le sessioni
restano visibili in Faddy ma non escono nel servizio Sailfor. La
configurazione non cancella righe gia importate. Chi partecipa con
un proprio account distinto mantiene la sua presenza.
