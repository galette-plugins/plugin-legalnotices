---
title: Galette Legal Notices
description: Insticksmodul för att hantera juridisk information
---

Insticksmodulen ger

* upp till **3 sidor** för juridisk information:
  - *Juridisk information* (för allmän juridisk information)
  - *Användarvillkor* (om sådana villkor behövs)
  - *Integritetspolicy* (för information om behandling av personuppgifter och
    användning av cookies)
* en **plattform för samtyckeshantering** (för avancerade användare)

## Installation

Hämta först insticksmodulen:

* [Hämta senaste Legal
  Notices-insticksmodulen!](https://github.com/galette-plugins/plugin-legalnotices/releases/latest)
* [Hämta nattbygget av Legal
  Notices-insticksmodulen!](https://galette.eu/download/plugins/galette-plugin-legal-notices-dev.tar.bz2)

Packa upp det hämtade arkivet i Galettes katalog `plugins`. Under Linux kan du
till exempel ersätta *{url}* och *{version}* med motsvarande värden:

```
$ cd /var/www/html/galette/plugins
$ wget {url}
$ tar xjvf galette-plugin-legal-notices-{version}.tar.bz2
```

## Initiera databasen

Insticksmodulen behöver flera tabeller i databasen för att fungera. Se [Galettes
gränssnitt för
insticksmoduler](https://doc.galette.eu/en/master/plugins/index.html#plugins-managment).

Klart, *Legal Notices*-insticksmodulen är installerad. :)

## Använda insticksmodulen

När insticksmodulen installerats läggs gruppen *Legal Notices* till i Galettes
meny när en användare är inloggad. Administratörer och personal kan då ange
inställningarna och redigera sidornas innehåll.

![Insticksmodulens meny](images/menu.jpg)

### Inställningar

![Inställningsvyn](images/settings.jpg)

Flera inställningar ändrar insticksmodulens beteende:

* **Aktivera sidan ”Juridisk information”**
* **Aktivera sidan ”Användarvillkor”**
* **Aktivera sidan ”Integritetspolicy”**
* **Flytta länkar till menyn ”Offentliga sidor”**: länkarna läggs som standard i
  sidfoten. Aktivera alternativet om du vill flytta dem till menyn ”Offentliga
  sidor”.
* **Reservspråk för oöversatta sidor**
* **Aktivera samtyckeshanteraren**
* **Dölj knappen ”Godkänn alla”**: aktivera inte detta alternativ om du behöver
  följa EU:s lagstiftning (GDPR och ePrivacy).
* **Dölj knappen ”Jag avböjer”**: aktivera inte detta alternativ om du behöver
  följa EU:s lagstiftning (GDPR och ePrivacy).
* **Cookiens livslängd**: ange maximal livslängd i dagar för den cookie som
  lagrar samtycket i webbläsaren. Därefter efterfrågas användarens samtycke
  igen.
* **Cookiedomän**: använd detta om du vill inhämta samtycke en gång för flera
  matchande domäner. Det förutsätter att du också använder Klaro! på de andra
  domänerna. Som standard används den aktuella domänen.
* **Aktivera ”localStorage”**: som standard lagras samtycket i en cookie i
  webbläsaren. Aktivera alternativet om du vill använda ”localStorage” i
  stället.

### Sidornas innehåll

![Vyn för sidornas innehåll](images/content.jpg)

Innehållet på varje **sida** kan redigeras på varje tillgängligt **språk**.

Du kan redigera **sidans brödtext** med den visuella redigeraren. Följande
ersättningsvärden kan användas. Se hjälpen i gränssnittet för detaljer:

* `{ASSO_NAME}`
* `{ASSO_SLOGAN}`
* `{ASSO_ADDRESS}`
* `{ASSO_ADDRESS_MULTI}`
* `{ASSO_PHONE}`
* `{ASSO_EMAIL}`
* `{ASSO_WEBSITE}`
* `{ASSO_PHONE_LINK}`
* `{ASSO_EMAIL_LINK}`

Du kan också ange en **extern URL** om sidan redan finns, till exempel på
föreningens webbplats. Om den anges inaktiveras redigering av brödtexten och
användarna omdirigeras till adressen.

Om båda fälten förblir tomma visas innehållet på det *reservspråk* som valts i
inställningarna.

### Om plattformen för samtyckeshantering

> **Obs** — För att använda plattformen för samtyckeshantering (CMP) behöver du
> förstå och kunna skriva JavaScript-kod.

Att aktivera CMP i inställningarna gör i sig inget användbart. Som standard
visas bara ett meddelande om de funktionella cookies som Galette lagrar.

![Dialogrutan för samtyckeshantering](images/cmp-modal.jpg)

Den lägger också till en länk i sidfoten för att öppna samtyckeshanteraren efter
att samtycke har inhämtats.

![CMP-länk i sidfoten](images/cmp-footer.jpg)

CMP är alltså bara användbart när du lägger till externa tjänster som kräver
användarens samtycke för att aktiveras i Galette, till exempel en analystjänst.

![CMP-meddelande](images/cmp-message.jpg)

### Hur lägger jag till en extern tjänst?

> **Obs** — Insticksmodulen använder
> [Klaro!](https://github.com/klaro-org/klaro-js) som plattform för
> samtyckeshantering (CMP). Kodexemplen nedan visar hur en enkel ytterligare
> tjänst läggs till. Läs [Klaro!:s dokumentation](https://klaro.org/docs) för
> fler detaljer och bättre förståelse.

1. Skapa först en egen mallfil med namnet `local_klaro_config.html.twig` i
   insticksmodulens katalog `templates/default`.

2. Lägg sedan till tjänsten i CMP. Använd följande kod i din egen mallfil och
   anpassa den efter dina behov. Mer information finns i CMP-dokumentationen, se
   [den kommenterade
   konfigurationsfilen](https://klaro.org/docs/integration/annotated-configuration).

   Exempel:

   ```
   <script type="text/javascript">
       let matomo = {
           name: 'matomo',
           purposes: ['analytics'],
           translations: {
               zz: {
                   title: 'Matomo'
               }
           }
       };
       klaroConfig.services.push(matomo);
   </script>
   ```

   Insticksmodulen har flera fördefinierade `purposes` för att ordna ytterligare
   tjänster i samtyckeshanteraren:

   * `functional` (tjänster i denna kategori är obligatoriska och kan inte
     avvisas av användaren)
   * `performance`
   * `analytics`
   * `marketing`
   * `advertising`

3. Lägg till sist koden som tjänsten tillhandahåller i din egen mallfil, *men
   med mindre ändringar* av attributen i taggen `script`. För mer information,
   läs andra delen av kapitlet [Getting
   Started](https://klaro.org/docs/getting-started) i CMP-dokumentationen.

   Exempel:

   ```
   <script type="text/plain" data-type="application/javascript" data-src="https://YOUR_MATOMO_URL" data-name="matomo"></script>
   ```
