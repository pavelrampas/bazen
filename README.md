# Obsazenost plaveckého bazénu České Budějovice

Historie obsazení plaveckého bazénu České Budějovice https://bazen.pavelrampas.cz/

## Nastavení

Zkopírujte `config.example.php` do `config.php` a vyplňte vlastní údaje k databázi a token. `config.php` se do Gitu neukládá.

## Cron

Návštěvnost ukládá `cron.php`, spouští se cestou k souboru:

```
*/30 6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22 * * * php /cesta/k/cron.php
```

Mimo dobu 7:00–21:59 skript nic neuloží. Při opakovaném spuštění ve stejné půlhodině data znovu nestahuje.

Z příkazové řádky token není potřeba. Pokud je soubor přístupný přes web, spustí se jen s tokenem z `config.php` (`cron.php?token=...`). Prázdný token ani ukázkový token `changeme` nepřijme.
