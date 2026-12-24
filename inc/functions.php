<?php
    // Allows autoversioning of css and js files

    /**
     *  Given a file, i.e. /css/base.css, appends the file's mtime as a query
     *  string, i.e. /css/base.css?v=1221534296, so browsers fetch the file again
     *  after it changes. A query string needs no server rewrite rules.
     *
     *  @param $file  The file to be loaded.  Must be an absolute path (i.e.
     *                starting with slash).
     */
    function auto_version($file)
    {
      if(strpos($file, '/') !== 0 || !file_exists($_SERVER['DOCUMENT_ROOT'] . $file))
      return $file;

      return $file . '?v=' . filemtime($_SERVER['DOCUMENT_ROOT'] . $file);
    }

    /**
     *  Renders the site-wide notice bar from a settings file (see inc/notice.php).
     *  Prints nothing when there is no message or it is outside its dates.
     *
     *  @param $file  Absolute path of the settings file.
     *  @param $now   Optional DateTimeImmutable, for testing.
     */
    function render_notice($file, $now = null)
    {
      if (!is_file($file)) return;
      $notice = require $file;
      if (!is_array($notice)) return;

      $message = trim($notice['message'] ?? '');
      if ($message === '') return;

      $tz  = new DateTimeZone('Europe/Amsterdam');
      $now = $now ?: new DateTimeImmutable('now', $tz);

      $from  = notice_date($notice['from']  ?? '', $tz, false);
      $until = notice_date($notice['until'] ?? '', $tz, true);
      if ($from  && $now < $from)  return;
      if ($until && $now > $until) return;

      $type = (($notice['type'] ?? 'info') === 'belangrijk') ? 'belangrijk' : 'info';
      $id   = substr(md5($message), 0, 8);   // a changed message is shown again after being closed

      echo '<div class="notice-bar notice-' . $type . '" role="status" data-notice-id="' . $id . '">'
         . '<p>' . $message . '</p></div>'
         // hide it straight away if the visitor already closed it (js/notice.js adds the close button)
         . '<script>try{if(sessionStorage.getItem("notice-' . $id . '"))document.currentScript.previousElementSibling.hidden=true}catch(e){}</script>';
    }

    /**
     *  Reads a 'YYYY-MM-DD' or 'YYYY-MM-DD HH:MM' string. A date without a time
     *  means the start of that day, or the end of it when $endOfDay is true.
     *  Returns null for an empty or unreadable value.
     */
    function notice_date($text, $tz, $endOfDay)
    {
      $text = trim((string) $text);
      if ($text === '') return null;
      try {
        $date = new DateTimeImmutable($text, $tz);
      } catch (Exception $e) {
        return null;
      }
      if ($endOfDay && preg_match('/^\d{4}-\d{2}-\d{2}$/', $text)) {
        $date = $date->setTime(23, 59, 59);
      }
      return $date;
    }

    /**
     *  Returns the GA4 measurement ID from the settings file (see inc/analytics.php),
     *  or '' when Analytics is switched off or the ID looks invalid.
     */
    function analytics_id($file)
    {
      if (!is_file($file)) return '';
      $settings = require $file;
      $id = is_array($settings) ? trim($settings['measurement_id'] ?? '') : '';
      return preg_match('/^G-[A-Z0-9]{6,}$/', $id) ? $id : '';
    }

    /**
     *  Prints the consent banner. It stays hidden until js/consent.js decides to
     *  show it, and nothing is sent to Google before the visitor accepts.
     */
    function render_consent_banner($id)
    {
      if ($id === '') return;
      echo '<div id="consent" class="consent-bar" role="dialog" aria-labelledby="consent-title" aria-describedby="consent-text" data-ga-id="' . htmlspecialchars($id, ENT_QUOTES) . '" hidden>'
         . '<p id="consent-title" class="consent-title">Cookies en meten</p>'
         . '<p id="consent-text">Ik gebruik Google Analytics om te meten hoe de website wordt gebruikt en om de site te verbeteren. '
         . 'Dat is tracking door Google, en alleen met uw toestemming. '
         . '<a href="/privacy.php#website-en-cookies">Meer informatie</a></p>'
         . '<div class="consent-actions">'
         . '<button type="button" class="consent-btn" data-consent="granted">Akkoord</button>'
         . '<button type="button" class="consent-btn" data-consent="denied">Liever niet</button>'
         . '</div></div>';
    }

    /**
     *  Prints the practice's structured data (schema.org JSON-LD) for search engines.
     *  Facts come from a settings file (inc/business.php); only the pages listed
     *  there ('show_on') carry it. Prints nothing if the file is missing or invalid.
     *
     *  @param $file  Absolute path of the settings file.
     *  @param $page  Path of the current page, e.g. '/index.php'.
     */
    function render_business_jsonld($file, $page)
    {
      if (!is_file($file)) return;
      $b = require $file;
      if (!is_array($b) || !in_array($page, $b['show_on'] ?? [], true)) return;

      $l = $b['location'];
      $address = [
        '@type'           => 'PostalAddress',
        'streetAddress'   => $l['street'],
        'postalCode'      => $l['postcode'],
        'addressLocality' => $l['city'],
        'addressCountry'  => $l['country'],
      ];

      $data = [
        '@context'  => 'https://schema.org',
        '@type'     => 'MedicalBusiness',
        'name'      => $b['name'],
        'url'       => $b['url'],
        'image'     => $b['image'],
        'email'     => $b['email'],
        'telephone' => $b['telephone'],
        'address'   => $address,
        'geo'       => ['@type' => 'GeoCoordinates', 'latitude' => $l['latitude'], 'longitude' => $l['longitude']],
        'location'  => ['@type' => 'Place', 'name' => $l['name'], 'url' => $l['url'], 'address' => $address],
        'employee'  => ['@type' => 'Person', 'name' => $b['person']['name'], 'jobTitle' => $b['person']['job_title']],
        'openingHoursSpecification' => [[
          '@type'     => 'OpeningHoursSpecification',
          'dayOfWeek' => $b['open_days'],
          'opens'     => $b['opens'],
          'closes'    => $b['closes'],
        ]],
        'sameAs'    => [$l['url']],
      ];

      echo '<script type="application/ld+json">'
         . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
         . '</script>' . "\n";
    }
?>
