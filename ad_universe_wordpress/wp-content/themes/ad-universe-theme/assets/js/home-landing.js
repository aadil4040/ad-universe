(() => {
  const page = document.querySelector('.ad-home-landing');
  if (!page) return;

  const translations = {
    'headline-first': ['दुकान के काउंटर से', 'દુકાનના કાઉન્ટરથી'],
    'headline-second': ['फील्ड सर्विस तक।', 'ફીલ્ડ સર્વિસ સુધી.'],
    'headline-copy': ['सर्विस, उपकरण और ग्राहक एक ही जगह संभालें।', 'સર્વિસ, ઉપકરણો અને ગ્રાહકોને એક જ જગ્યાએ સંભાળો.'],
    trial: ['मुफ़्त ट्रायल शुरू करें', 'મફત ટ્રાયલ શરૂ કરો'],
    washing: ['वॉशिंग मशीन', 'વૉશિંગ મશીન'],
    purifier: ['आरओ वॉटर प्यूरीफायर', 'આરઓ વૉટર પ્યુરિફાયર'],
    geyser: ['गीज़र', 'ગીઝર'],
    aircon: ['स्प्लिट एसी', 'સ્પ્લિટ એસી'],
    softener: ['वॉटर सॉफ्टनर', 'વૉટર સૉફ્ટનર'],
    preview: ['ईआरपी डैशबोर्ड', 'ઈઆરપી ડૅશબોર્ડ'],
    trend: ['सर्विस रुझान', 'સર્વિસ વલણ'],
    activity: ['हाल की गतिविधि', 'તાજેતરની પ્રવૃત્તિ'],
    appointment: ['सर्विस जॉब', 'સર્વિસ જૉબ'],
    assigned: ['सौंपा गया', 'સોંપાયેલ'],
    appliance: ['उपकरण', 'ઉપકરણ'],
    registered: ['पंजीकृत', 'નોંધાયેલ'],
    'gst-invoice': ['जीएसटी इनवॉइस', 'જીએસટી ઇન્વૉઇસ'],
    paid: ['भुगतान हुआ', 'ચૂકવેલ'],
    'feature-customer': ['ग्राहक 360', 'ગ્રાહક 360'],
    'copy-customer': ['ग्राहक की जानकारी, उपकरण और सर्विस का इतिहास एक ही प्रोफ़ाइल में रखें।', 'ગ્રાહકની વિગતો, ઉપકરણો અને સર્વિસ ઇતિહાસ એક જ પ્રોફાઇલમાં રાખો.'],
    profile: ['ग्राहक प्रोफ़ाइल', 'ગ્રાહક પ્રોફાઇલ'],
    history: ['सर्विस इतिहास', 'સર્વિસ ઇતિહાસ'],
    contracts: ['अनुबंध और एएमसी', 'કરાર અને એએમસી'],
    'feature-appliances': ['उपकरण और ओटीपी', 'ઉપકરણો અને ઓટીપી'],
    'copy-appliances': ['उपकरण पंजीकृत करें, वारंटी देखें और 6 अंकों के ओटीपी से सर्विस जॉब पूरा करें।', 'ઉપકરણો નોંધો, વૉરંટી તપાસો અને 6 અંકના ઓટીપીથી સર્વિસ જૉબ પૂર્ણ કરો.'],
    registration: ['उपकरण पंजीकरण', 'ઉપકરણ નોંધણી'],
    warranty: ['वारंटी ट्रैकिंग', 'વૉરંટી ટ્રૅકિંગ'],
    verification: ['ओटीपी सत्यापन', 'ઓટીપી ચકાસણી'],
    'feature-billing': ['जीएसटी बिलिंग', 'જીએસટી બિલિંગ'],
    'copy-billing': ['जीएसटी इनवॉइस और क्रेडिट नोट बनाएँ, और ग्राहक भुगतान दर्ज करें।', 'જીએસટી ઇન્વૉઇસ અને ક્રેડિટ નોટ બનાવો તથા ગ્રાહક ચુકવણી નોંધો.'],
    invoice: ['जीएसटी इनवॉइस', 'જીએસટી ઇન્વૉઇસ'],
    credit: ['क्रेडिट नोट', 'ક્રેડિટ નોટ'],
    receipts: ['भुगतान रसीदें', 'ચુકવણી રસીદો'],
    'feature-stock': ['एएमसी, ईएमआई और स्टॉक', 'એએમસી, ઈએમઆઈ અને સ્ટૉક'],
    'copy-stock': ['नवीनीकरण की तारीखें, किस्त की वसूली और स्पेयर पार्ट्स का स्टॉक संभालें।', 'નવીકરણની તારીખો, હપ્તાની વસૂલાત અને સ્પેર પાર્ટ્સનો સ્ટૉક સંભાળો.'],
    renewal: ['एएमसी नवीनीकरण', 'એએમસી નવીકરણ'],
    installments: ['ईएमआई वसूली', 'ઈએમઆઈ વસૂલાત'],
    inventory: ['स्पेयर पार्ट्स का स्टॉक', 'સ્પેર પાર્ટ્સનો સ્ટૉક'],
    soon: ['जल्द आ रहा है', 'ટૂંક સમયમાં'],
    portal: ['साइन इन / सर्विस पोर्टल', 'સાઇન ઇન / સર્વિસ પોર્ટલ'],
    play: ['उपकरण एनीमेशन चलाएँ', 'ઉપકરણનું ઍનિમેશન ચલાવો'],
    pause: ['उपकरण एनीमेशन रोकें', 'ઉપકરણનું ઍનિમેશન અટકાવો'],
  };

  const labels = [...page.querySelectorAll('[data-ad-home-label]')].map(element => ({
    element,
    key: element.dataset.adHomeLabel,
    initial: element.textContent,
  }));
  const video = page.querySelector('.ad-home-video');
  const motionButton = page.querySelector('.ad-home-motion');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let language = -1;
  let wantsPlayback = !reducedMotion.matches;
  let inView = false;

  function translate(key, initial) {
    return translations[key]?.[language] ?? initial;
  }

  function syncMotionButton() {
    if (!video || !motionButton) return;
    const playing = !video.paused;
    motionButton.classList.toggle('is-playing', playing);
    const label = translate(playing ? 'pause' : 'play', playing ? motionButton.dataset.pauseLabel : motionButton.dataset.playLabel);
    motionButton.setAttribute('aria-label', label);
    motionButton.title = label;
  }

  function syncLanguage() {
    language = ['hi', 'gu'].indexOf(document.documentElement.dataset.lang);
    labels.forEach(({element, key, initial}) => {
      const next = translate(key, initial);
      if (element.textContent !== next) element.textContent = next;
    });
    syncMotionButton();
  }

  function syncPlayback() {
    if (!video) return;
    if (wantsPlayback && inView) {
      video.play().catch(syncMotionButton);
    } else if (!video.paused) {
      video.pause();
    }
  }

  new MutationObserver(syncLanguage).observe(document.documentElement, {attributes: true, attributeFilter: ['data-lang']});
  syncLanguage();
  if (video && motionButton) {
    motionButton.hidden = false;
    motionButton.addEventListener('click', () => {
      wantsPlayback = video.paused;
      syncPlayback();
    });
    video.addEventListener('playing', syncMotionButton);
    video.addEventListener('pause', syncMotionButton);
    reducedMotion.addEventListener('change', event => {
      wantsPlayback = !event.matches;
      syncPlayback();
    });

    if ('IntersectionObserver' in window) {
      new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting;
        syncPlayback();
      }, {threshold: 0.2}).observe(video);
    } else {
      inView = true;
      syncPlayback();
    }
  }
})();
