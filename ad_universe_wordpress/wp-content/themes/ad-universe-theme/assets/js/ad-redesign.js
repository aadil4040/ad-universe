/* ==========================================================================
   AD Universe — Figma "Dashboard CRM (Community)" Interactive Engine v2.0
   1. Global Dark & Light Mode Toggle (Website + All Portals + Mobile)
   2. 3-Language Switcher (English / हिंदी / ગુજરાતી) with Lossless DOM Sync
   3. Universal Searchable Comboboxes (Upgrades EVERY <select> site-wide)
   4. Customer 360 workspace and live search filters
   ========================================================================== */
(function () {
  'use strict';

  var THEME_KEY = 'ad_theme';
  var LANG_KEY = 'ad_lang';

  var I18N_MAP = {
    hi: {
      "Dashboard": "डैशबोर्ड",
      "Customer 360 Directory": "ग्राहक 360 सूची",
      "Add Customer 360 Profile": "ग्राहक 360 प्रोफ़ाइल जोड़ें",
      "No customers yet. Add your first customer to open their Customer 360 profile.": "अभी कोई ग्राहक नहीं है। ग्राहक 360 प्रोफ़ाइल खोलने के लिए पहला ग्राहक जोड़ें।",
      "Jobs & Tickets": "जॉब और टिकट",
      "AMC & Installments": "AMC और किस्तें",
      "Stock & Purchase": "स्टॉक और खरीद",
      "Billing & GST": "बिलिंग और GST",
      "CRM Masters": "CRM मास्टर्स",
      "Service Operations & Live Dispatch": "सेवा संचालन और लाइव डिस्पैच",
      "Manage service requests, technician assignments and field visits.": "सेवा अनुरोध, टेक्नीशियन की नियुक्ति और फ़ील्ड विज़िट प्रबंधित करें।",
      "Search customer, mobile, ticket or appliance…": "ग्राहक, मोबाइल, टिकट या उपकरण खोजें…",
      "Auto Dispatch": "ऑटो डिस्पैच",
      "New Service Ticket": "नया सर्विस टिकट",
      "Total Tickets (Today)": "कुल टिकट (आज)",
      "SLA On-Time": "समय पर SLA",
      "Filter Jobs & Tickets": "जॉब और टिकट फ़िल्टर करें",
      "Search tickets": "टिकट खोजें",
      "Ticket, customer, area…": "टिकट, ग्राहक, इलाका…",
      "Date Range": "तारीख़ की सीमा",
      "All dates": "सभी तारीख़ें",
      "Last 7 days": "पिछले 7 दिन",
      "Custom range": "तारीख़ें चुनें",
      "From": "से",
      "To": "तक",
      "Area / City": "इलाका / शहर",
      "All areas": "सभी इलाके",
      "Apply Filters": "फ़िल्टर लगाएँ",
      "No matching tickets": "कोई टिकट नहीं मिला",
      "Live Technicians": "लाइव टेक्नीशियन",
      "No active technicians": "कोई सक्रिय टेक्नीशियन नहीं",
      "Live Dispatch – Route View": "लाइव डिस्पैच – रूट देखें",
      "Service Schedule": "सेवा शेड्यूल",
      "Schedule date": "निर्धारित तारीख़",
      "Schedule Time": "निर्धारित समय",
      "No visits scheduled for this date.": "इस तारीख़ को कोई विज़िट निर्धारित नहीं है।",
      "Dispatch Queue": "डिस्पैच क्यू",
      "No unassigned tickets.": "बिना नियुक्ति का कोई टिकट नहीं है।",
      "Manage ticket status & OTP": "टिकट की स्थिति और OTP प्रबंधित करें",
      "Suggested by service area, online status and active workload. Confirm to save the assignment.": "सुझाव सेवा क्षेत्र, ऑनलाइन स्थिति और वर्तमान काम पर आधारित है। नियुक्ति सेव करने के लिए पुष्टि करें।",
      "Select a technician": "टेक्नीशियन चुनें",
      "Customers & CRM": "ग्राहक और CRM",
      "Customer 360": "ग्राहक 360",
      "Add Job / Ticket": "जॉब / टिकट जोड़ें",
      "Add Customer": "ग्राहक जोड़ें",
      "New Ticket": "नया टिकट",
      "New Job": "नई जॉब",
      "New Invoice": "नया बिल",
      "View Stock": "स्टॉक देखें",
      "Total Purchases": "कुल खरीद",
      "Parts Consumed": "इस्तेमाल किए गए पार्ट्स",
      "Sales After Parts": "पार्ट्स की लागत घटाकर बिक्री",
      "Invoiced Sales": "बिल की गई बिक्री",
      "From issued invoices": "जारी किए गए बिलों से",
      "After Parts": "पार्ट्स की लागत घटाकर",
      "Units": "उपकरण",
      "Unit": "उपकरण",
      "Bill": "बिल",
      "Part": "पार्ट",
      "Job": "जॉब",
      "Bills": "बिल",
      "Cost": "लागत",
      "Parts": "पार्ट्स",
      "Jobs": "जॉब",
      "Paid": "भुगतान हो गया",
      "Unpaid": "भुगतान बाकी",
      "No installment plan": "कोई किस्त योजना नहीं",
      "Profile, contact details and credit": "प्रोफाइल, संपर्क और क्रेडिट",
      "Active Customer": "सक्रिय ग्राहक",
      "Inactive Customer": "निष्क्रिय ग्राहक",
      "Credit Limit": "क्रेडिट सीमा",
      "Loyalty": "लॉयल्टी",
      "Pts": "पॉइंट्स",
      "Category": "श्रेणी",
      "Brand / OEM": "ब्रांड / OEM",
      "City / Area": "शहर / इलाका",
      "Email": "ईमेल",
      "Contact Person": "संपर्क व्यक्ति",
      "Transport": "परिवहन",
      "Consignee": "माल प्राप्तकर्ता",
      "Call": "कॉल",
      "WhatsApp": "व्हाट्सऐप",
      "More": "अधिक",
      "Registered Appliances & Warranty": "रजिस्टर्ड उपकरण और वारंटी",
      "Appliance records and coverage": "उपकरण विवरण और वारंटी",
      "Warranty Active": "वारंटी सक्रिय",
      "Warranty Expired": "वारंटी समाप्त",
      "Purchase": "खरीद",
      "Until": "तक",
      "No appliances registered yet.": "अभी कोई उपकरण रजिस्टर नहीं है।",
      "Service Jobs & Tickets": "सर्विस जॉब और टिकट",
      "Service history and completion verification": "सर्विस इतिहास और पूर्णता सत्यापन",
      "No service jobs yet.": "अभी कोई सर्विस जॉब नहीं है।",
      "New": "नया",
      "Assigned": "असाइन किया गया",
      "Completed": "पूरा हुआ",
      "In Progress": "काम चल रहा है",
      "OTP Pending": "OTP बाकी",
      "Cancelled": "रद्द",
      "GST Billing & Invoices": "GST बिलिंग और बिल",
      "Invoices, tax and payment status": "बिल, टैक्स और भुगतान की स्थिति",
      "Invoice No.": "बिल नंबर",
      "Date": "तारीख",
      "Amount": "राशि",
      "Status": "स्थिति",
      "No invoices issued yet.": "अभी कोई बिल जारी नहीं हुआ है।",
      "Spare Parts Used": "इस्तेमाल किए गए स्पेयर पार्ट्स",
      "Approved parts used for this customer": "इस ग्राहक के लिए मंज़ूर किए गए पार्ट्स",
      "Part / Item": "पार्ट / आइटम",
      "Qty Used": "इस्तेमाल की मात्रा",
      "Parts Amount": "पार्ट्स की राशि",
      "No approved parts usage.": "पार्ट्स का कोई मंज़ूर इस्तेमाल नहीं है।",
      "AMC & EMI Status": "AMC और EMI स्थिति",
      "Service contracts and installment plans": "सर्विस अनुबंध और किस्त योजनाएं",
      "Expired": "समाप्त",
      "EMI Plan": "EMI योजना",
      "No AMC recorded.": "कोई AMC दर्ज नहीं है।",
      "Performance / Profit": "प्रदर्शन / मुनाफा",
      "Monthly Sales (before GST)": "मासिक बिक्री (GST से पहले)",
      "No billed sales history.": "बिल की गई बिक्री का इतिहास नहीं है।",
      "Service Verification (6-Digit OTP)": "सर्विस सत्यापन (6 अंकों का OTP)",
      "No OTP awaiting verification.": "सत्यापन के लिए कोई OTP लंबित नहीं है।",
      "Ticket": "टिकट",
      "6-Digit OTP": "6 अंकों का OTP",
      "Send OTP": "OTP भेजें",
      "Send OTP via WhatsApp": "व्हाट्सऐप से OTP भेजें",
      "Verify OTP": "OTP सत्यापित करें",
      "OTP could not be verified. Check the code and try again.": "OTP सत्यापित नहीं हुआ। कोड जांचें और फिर कोशिश करें।",
      "Loading customer profile…": "ग्राहक प्रोफाइल लोड हो रही है…",
      "Could not load this customer profile.": "यह ग्राहक प्रोफाइल लोड नहीं हुई।",
      'Overview': 'ओवरव्यू',
      'Features': 'फीचर्स',
      'Pricing & Plans': 'प्लान और कीमतें',
      'Online Store & RO': 'ऑनलाइन स्टोर और RO',
      'Doorstep Service': 'डोरस्टेप सर्विस',
      'Workspace guide': 'वर्कस्पेस गाइड',
      'Contact': 'संपर्क करें',
      'Product & Store': 'प्रोडक्ट और स्टोर',
      'Workspaces': 'वर्कस्पेस',
      'Customer Portal': 'कस्टमर पोर्टल',
      'Technician App': 'टेक्नीशियन ऐप',
      'CRM / Billing / Admin': 'CRM / बिलिंग / एडमिन',
      'Request a free trial': 'फ्री ट्रायल शुरू करें',
      'Become a reseller': 'रीसेलर बनें',
      'Sign in': 'साइन इन',
      'Sign out': 'लॉग आउट',
      'Logout': 'लॉग आउट',
      'Store': 'स्टोर',
      'Workspace': 'वर्कस्पेस',
      'Online Store & Service': 'ऑनलाइन स्टोर और सर्विस',
      'Free Trial & Reseller': 'फ्री ट्रायल और रीसेलर',
      'From the counter': 'काउंटर से लेकर',
      'to the field.': 'फील्ड तक।',
      'Water service & ERP software': 'वॉटर सर्विस और ERP सॉफ्टवेयर',
      'Tools for your team': 'आपकी टीम के टूल्स',
      'Billing, Purchase & Accounts': 'बिलिंग, परचेज और अकाउंट्स',
      'CRM, OTP & Maintenance': 'CRM, OTP और मेंटेनेंस',
      'Contact the team': 'टीम से संपर्क करें',
      'Request a walkthrough': 'डेमो बुक करें',
      'Customer Self-Service': 'कस्टमर सेल्फ-सर्विस',
      'Field Operations': 'फील्ड ऑपरेशंस',
      'Private Earnings': 'प्राइवेट कमाई',
      'Platform Owner (Private)': 'प्लेटफॉर्म ओनर (प्राइवेट)',
      'Companies, Plans & Resellers': 'कंपनियां, प्लान और रीसेलर',
      'CRM & Service': 'CRM और सर्विस',
      'Customer 360, Appliances & Tickets': 'कस्टमर 360, उपकरण और टिकट',
      'Leads, Form Builders & Projects': 'लीड्स, फॉर्म बिल्डर और प्रोजेक्ट्स',
      'Technicians & Party Allocation': 'टेक्नीशियन और पार्टी आवंटन',
      'AMC, PM & Rental Billing': 'AMC, PM और रेंटल बिलिंग',
      'ERP, Purchase & Accounts': 'ERP, परचेज और अकाउंट्स',
      'Purchase, PO, GRN & Suppliers': 'परचेज, PO, GRN और सप्लायर्स',
      'Inventory, Approvals, BOM & Barcode': 'इन्वेंटरी, अप्रूवल, BOM और बारकोड',
      'GST Sales, Split Pay & Print': 'GST सेल्स, स्प्लिट पे और प्रिंट',
      'Accounts, P&L, Ledger & GSTR': 'अकाउंट्स, P&L, लेजर और GSTR',
      'HR, Store & Admin': 'HR, स्टोर और एडमिन',
      'HR, Payroll, Leaves & Form 16': 'HR, पेरोल, छुट्टियां और फॉर्म 16',
      'Web Orders, Loyalty & Settings': 'वेब ऑर्डर, लॉयल्टी और सेटिंग्स',
      'Users & Integrity Snapshot': 'यूजर्स और सिस्टम स्नैपशॉट',
      'Assigned Complaints & Parts': 'असाइन शिकायतें और पार्ट्स',
      'Duty, GPS & Travel Claims': 'ड्यूटी, GPS और ट्रैवल क्लेम',
      'My Commission & History': 'मेरा कमीशन और हिस्ट्री',
      'My Invoices': 'मेरे बिल',
      'Open Complaints': 'खुली शिकायतें',
      'Customers (360)': 'कस्टमर (360)',
      'Active AMCs': 'सक्रिय AMC',
      'Collected Revenue': 'प्राप्त रेवेन्यू',
      'Plan Validity': 'प्लान वैधता',
      'Active Visits': 'सक्रिय विजिट',
      'Total Assigned': 'कुल असाइन',
      'Available Parts': 'उपलब्ध पार्ट्स',
      'My Appliances': 'मेरे उपकरण',
      'My Commission Rate': 'मेरी कमीशन दर',
      'My Commission Wallet': 'मेरा कमीशन वॉलेट',
      'Service & Revenue Overview': 'सर्विस और रेवेन्यू ओवरव्यू',
      'Ticket & SLA Progress': 'टिकट और SLA प्रगति',
      'Upcoming Schedules': 'आगामी शेड्यूल',
      'Add Customer 360 Profile (5-Tab Master)': 'नया कस्टमर 360 प्रोफाइल जोड़ें',
      'Register Customer Appliance & Create Complaint': 'कस्टमर उपकरण रजिस्टर करें और शिकायत बनाएं',
      'Complaints & 6-Digit OTP Lifecycle': 'शिकायतें और 6-अंकीय OTP प्रक्रिया',
      'My Assigned Complaints (Active & Multi-Job Queue)': 'मेरी असाइन की गई शिकायतें',
      'Customer 360 Directory (Click to Inspect Appliances, Bills & Points)': 'कस्टमर 360 डायरेक्टरी (विवरण, बिल और पॉइंट्स देखें)',
      'Dynamic Lead & Ticket Form Builder': 'डायनामिक लीड और टिकट फॉर्म बिल्डर',
      'Save Customer 360': 'कस्टमर 360 सेव करें',
      'Register Appliance': 'उपकरण रजिस्टर करें',
      'Create Ticket': 'टिकट बनाएं',
      'Submit Ticket': 'टिकट सबमिट करें',
      'Open Customer 360': 'कस्टमर 360 खोलें',
      'Save Technician': 'टेक्नीशियन सेव करें',
      'Add Custom Field': 'कस्टम फ़ील्ड जोड़ें',
      'Target Form': 'लक्ष्य फॉर्म',
      'Field Label *': 'फ़ील्ड का नाम *',
      'Field Type': 'फ़ील्ड प्रकार',
      'Customer *': 'कस्टमर चुनें *',
      'Assign Technician': 'टेक्नीशियन चुनें',
      'Assigned Complaint *': 'असाइन शिकायत चुनें *',
      'Spare Part Used *': 'इस्तेमाल किया गया पार्ट *',
      'Quantity': 'मात्रा',
      'Amount Taken (₹)': 'ली गई राशि (₹)',
      'Customer Payment Mode': 'भुगतान का तरीका',
      'Submit Parts for Office Approval': 'ऑफिस अप्रूवल के लिए पार्ट्स भेजें',
      'Update': 'अपडेट करें',
      'Customer 360 Dossier': 'कस्टमर 360 डोजियर',
      'Dark': 'डार्क',
      'Light': 'लाइट',
      'AD Universe Access': 'AD यूनिवर्स लॉगिन',
      'Select your division portal to continue': 'आगे बढ़ने के लिए अपना पोर्टल चुनें',
      'Shopping Bag': 'शॉपिंग बैग',
      'Place Online Order': 'ऑनलाइन ऑर्डर करें',
      'Filter menu...': 'मेनू खोजें...',
      'Search customers, tickets, modules...': 'कस्टमर, टिकट, मॉड्यूल खोजें...',
      'Search options...': 'विकल्प खोजें...',
      'No matching options': 'कोई परिणाम नहीं मिला',
      'Select Customer...': 'कस्टमर खोजें या चुनें...',
      'Overview & Credit': 'ओवरव्यू और क्रेडिट',
      'Appliances': 'उपकरण',
      'Complaints': 'शिकायतें',
      'Invoices & AMC': 'बिल और AMC',
      'Loyalty & Actions': 'लॉयल्टी और एक्शन',
      'Dashboard Overview': 'डैशबोर्ड ओवरव्यू',
      'Locations, SMTP, SMS & Webhooks': 'लोकेशन, SMTP, SMS और वेबहुक',
      'Subscriptions, Support & Custom': 'सब्सक्रिप्शन, सपोर्ट और कस्टम',
      'Quick Workspace Launch': 'त्वरित वर्कस्पेस लॉन्च',
      'Quick Actions': 'त्वरित एक्शन',
      'Customer 360 & Tickets': 'कस्टमर 360 और टिकट',
      'Inventory & Approvals': 'इन्वेंटरी और अप्रूवल',
      'GST Billing & Print': 'GST बिलिंग और प्रिंट',
      'Locations Master (Country, State & City)': 'लोकेशन मास्टर (देश, राज्य और शहर)',
      'Save State / City': 'राज्य / शहर सेव करें',
      'Email SMTP, SMS API & WhatsApp Cloud API': 'ईमेल SMTP, SMS API और व्हाट्सएप API',
      'Save Messaging Config': 'मैसेजिंग सेटिंग सेव करें',
      'Connect CRM Leads (Google Ads & Facebook Lead Webhooks)': 'CRM लीड वेबहुक (Google Ads और Facebook)',
      'Connect Webhook': 'वेबहुक कनेक्ट करें',
      'Test Google Lead Capture': 'Google लीड टेस्ट करें',
      'Test Facebook Lead Capture': 'Facebook लीड टेस्ट करें',
      'My Subscriptions & Plan Quotas': 'मेरा सब्सक्रिप्शन और प्लान कोटा',
      'Print Subscription': 'सब्सक्रिप्शन प्रिंट करें',
      'Add Support Ticket or Customization Request': 'सपोर्ट टिकट या कस्टमाइजेशन जोड़ें',
      'Submit Ticket / Request': 'टिकट / रिक्वेस्ट सबमिट करें',
      'Support & Customization Tickets': 'सपोर्ट और कस्टमाइजेशन टिकट',
      'Save Company Master Settings': 'कंपनी मास्टर सेटिंग सेव करें',
      'Save Lead': 'लीड सेव करें',
      'Save Project': 'प्रोजेक्ट सेव करें',
      'Save Supplier': 'सप्लायर सेव करें',
      'Generate Payroll': 'पेरोल जनरेट करें',
      'Run Integrity Snapshot': 'सिस्टम स्नैपशॉट चलाएं',
      'Create Account': 'अकाउंट बनाएं',
      'Allocate Rental Plant': 'रेंटल प्लांट अलॉट करें',
      'Approve': 'अप्रूव करें',
      'Reject': 'रिजेक्ट करें',
      'Copy': 'कॉपी करें',
      'Print': 'प्रिंट करें',
      'Send': 'भेजें',
      'Search customers by Name, Mobile, Code or Area...': 'नाम, मोबाइल, कोड या क्षेत्र से कस्टमर खोजें...',
      'All Modules': 'सभी मॉड्यूल',
      'CRM & Field': 'CRM और फील्ड',
      'Billing & Purchase': 'बिलिंग और परचेज',
      'Accounts & GST': 'अकाउंट्स और GST',
      'HR & Payroll': 'HR और पेरोल',
      'Webshop & SaaS': 'वेबशॉप और SaaS',
      'Start Free Trial': 'फ्री ट्रायल शुरू करें',
      'Book Doorstep Service': 'डोरस्टेप सर्विस बुक करें',
      'Open Online Store': 'ऑनलाइन स्टोर खोलें',
      'All Details': 'सभी विवरण',
      'About Website & Platform Details': 'वेबसाइट और प्लेटफॉर्म की पूरी जानकारी',
      'F & Q': 'सवाल-जवाब',
      'Why Choose Us & Frequently Asked Questions': 'हमें क्यों चुनें और अक्सर पूछे जाने वाले प्रश्न',
      'Founder & Leadership — AD Universe': 'संस्थापक और नेतृत्व — AD यूनिवर्स',
      'Google Reviews': 'गूगल रिव्यूज',
      'Trusted by Service & Enterprise Teams': 'सर्विस और बिजनेस टीमों का भरोसा',
      'Sign In / Service Portal': 'साइन इन / सर्विस पोर्टल',
      'Active': 'सक्रिय',
      'Coming Soon': 'जल्द आ रहा है',
      'AD Sales & Service Hub': 'AD सेल्स एंड सर्विस हब',
      'Open Map & Directions': 'मैप और लोकेशन खोलें',
      'Total Calls': 'कुल कॉल्स',
      'CRM & Service Masters': 'CRM और सर्विस मास्टर्स',
      'Bulk Import Masters CSV': 'बल्क CSV मास्टर इम्पोर्ट',
      'Due Installments': 'बकाया किश्तें (EMI)',
      'Monthly PM & Service Calendar': 'मासिक PM और सर्विस कैलेंडर',
      'Issue / Return Stock to Employee': 'कर्मचारी को स्टॉक दें / वापस लें',
      'User Permissions Matrix': 'यूजर परमिशन मैट्रिक्स',
      'Open Full Graphical 360 View': 'ग्राफिकल कस्टमर 360 खोलें',
      'Service & AMC': 'सर्विस और AMC',
      'Service Calendar & Bulk Assign': 'सर्विस कैलेंडर और बल्क असाइन',
      'Create AMC Contract': 'नया AMC अनुबंध बनाएं',
      'PM Service Schedules': 'PM सर्विस शेड्यूल',
      'AMC Installments': 'AMC किश्तें',
      'Rental Plant Billing': 'रेंटल प्लांट बिलिंग',
      'Service & AMC Reminders': 'सर्विस और AMC रिमाइंडर',
      'SMS / WhatsApp Templates': 'SMS / व्हाट्सऐप टेम्पलेट',
      'Sent Messages Log': 'भेजे गए संदेशों का लॉग',
      'Master': 'मास्टर',
      'Countries & States (World)': 'देश और राज्य (विश्व)',
      'Cities, Areas & Pincodes': 'शहर, क्षेत्र और पिनकोड',
      'Brands & Categories': 'ब्रांड और श्रेणियां',
      'AMC Plans (Features & Desc)': 'AMC प्लान (फीचर्स और विवरण)',
      'Products & Spares Warranty': 'प्रोडक्ट और स्पेयर्स वारंटी',
      'OEM / Manufacturers': 'OEM / निर्माता',
      'HSN & Tax Codes': 'HSN और टैक्स कोड',
      'Complaint Issues': 'शिकायत के कारण',
      'Complaint / Lead Sources': 'शिकायत / लीड स्रोत',
      'Payment Modes': 'भुगतान के तरीके',
      'Expense Types': 'खर्च के प्रकार',
      'Terms & Job Policies': 'नियम और जॉब नीतियां',
      'All CRM Masters Table': 'सभी CRM मास्टर तालिका',
      'Bulk CSV Import': 'बल्क CSV इम्पोर्ट',
      'Leads & Form Builder': 'लीड और फॉर्म बिल्डर',
      'Technicians & HR': 'टेक्नीशियन और HR',
      'Purchase, Inventory & Mfg': 'खरीद, इन्वेंटरी और निर्माण',
      'Manufacturing & Custom BOM': 'मैन्युफैक्चरिंग और कस्टम BOM',
      'Production Orders & Checklist': 'प्रोडक्शन ऑर्डर और चेकलिस्ट',
      'Production Orders & Visual Guide': 'प्रोडक्शन ऑर्डर और विजुअल गाइड',
      'Manufacturing BOM & Custom Order': 'मैन्युफैक्चरिंग BOM और कस्टम ऑर्डर',
      'Manufacturing BOM & Custom Customer Machine Order': 'मैन्युफैक्चरिंग BOM और कस्टम मशीन ऑर्डर',
      'Manufacturing Orders, Visual Assembly Guide & Stock Posting': 'प्रोडक्शन ऑर्डर, विजुअल असेंबली गाइड और स्टॉक पोस्टिंग',
      'Select Finished Product (Inventory SKU or New Custom)': 'तैयार प्रोडक्ट चुनें (स्टॉक SKU या नया कस्टम)',
      '+ Assemble New Custom Product SKU': '+ नया कस्टम प्रोडक्ट SKU असेंबल करें',
      'Finished / Custom Product Name *': 'तैयार / कस्टम प्रोडक्ट का नाम *',
      'For Customer (Optional)': 'ग्राहक के लिए (वैकल्पिक)',
      'In-House Stock Assembly (No Customer)': 'इन-हाउस स्टॉक असेंबली (ग्राहक बिना)',
      'Production Qty *': 'उत्पादन मात्रा *',
      'Raw Materials / Spare Parts BOM (Auto Stock Cost & Visual Assembly Guide)': 'कच्चा माल / स्पेयर पार्ट्स BOM (ऑटो लागत और विजुअल गाइड)',
      'Add Component Row': 'पार्ट जोड़ें',
      'Select Spare Part from Stock...': 'स्टॉक से स्पेयर पार्ट चुनें...',
      'Labour Charges (₹)': 'लेबर चार्ज (₹)',
      'Additional Charges / Packaging (₹)': 'अतिरिक्त खर्च / पैकेजिंग (₹)',
      'Finished Selling Price / Unit (₹)': 'तैयार बिक्री मूल्य / यूनिट (₹)',
      'Allocate Assembly to Staff / Technician': 'असेंबली स्टाफ / टेक्नीशियन को सौंपें',
      'Assign Later / Workshop': 'बाद में सौंपें / वर्कशॉप',
      'Raw Components:': 'कच्चा माल:',
      'Labour + Extra:': 'लेबर + अतिरिक्त:',
      'Total Manufacturing Cost:': 'कुल निर्माण लागत:',
      'Per-Unit Cost:': 'प्रति यूनिट लागत:',
      'Create Manufacturing Order': 'मैन्युफैक्चरिंग ऑर्डर बनाएं',
      'Visual Parts': 'विजुअल पार्ट्स',
      'Complete & Stock': 'पूरा करें और स्टॉक जोड़ें',
      'Stock Posted': 'स्टॉक जुड़ गया',
      'Visual Assembly Guide & Raw Parts Checklist': 'विजुअल असेंबली गाइड और रॉ पार्ट्स चेकलिस्ट',
      'Billing & Accounts': 'बिलिंग और अकाउंट्स',
      'Create GST Invoice / Quote': 'GST बिल / कोटेशन बनाएं',
      'Invoices, Held Bills & Print': 'बिल, होल्ड बिल और प्रिंट',
      'GSTR & P&L Summary': 'GSTR और लाभ-हानि सारांश',
      'Post Journal / Expense': 'जर्नल / खर्च दर्ज करें',
      'Day Book & Bank Reconcile': 'डे बुक और बैंक मिलान',
      'Store, Settings & Admin': 'स्टोर, सेटिंग्स और एडमिन',
      'Staff & Seat Quotas': 'स्टाफ और सीट कोटा',
      'Customers': 'ग्राहक',
      'Customer List': 'ग्राहक सूची',
      'Add Customer': 'ग्राहक जोड़ें',
      'Edit Customer': 'ग्राहक संपादित करें',
      'ID / Password': 'ID / पासवर्ड',
      'Register Appliance': 'उपकरण रजिस्टर करें',
      'Appliances List': 'उपकरणों की सूची',
      'Bulk Import / Export': 'बल्क इम्पोर्ट / एक्सपोर्ट',
      'Analytics & SLA': 'एनालिटिक्स और SLA',
      'Executive Analytics & SLA Overview': 'एग्जीक्यूटिव एनालिटिक्स और SLA ओवरव्यू',
      'Open Drill-Down Report': 'विस्तृत रिपोर्ट खोलें',
      'Analytical': 'विश्लेषणात्मक',
      'Detailed': 'विस्तृत',
      'Total Calls': 'कुल कॉल्स',
      'Open / Active': 'खुली / सक्रिय',
      'New Complaints': 'नई शिकायतें',
      'Pending Services': 'बकाया सर्विसेज',
      'Assigned Calls': 'असाइन कॉल्स',
      'Pending / New Calls': 'बकाया / नई कॉल्स',
      'Calls Closed': 'बंद हुई कॉल्स',
      'Breakdown Calls': 'ब्रेकडाउन कॉल्स',
      'PM Service Calls': 'PM सर्विस कॉल्स',
      'Registered Appliances': 'रजिस्टर्ड उपकरण',
      'Total Customers': 'कुल ग्राहक',
      'Active Accounts': 'सक्रिय खाते',
      'Service Requests': 'सेवा अनुरोध',
      'Month-Wise Service & Revenue Trend': 'महीने के अनुसार सर्विस और आय ट्रेंड',
      'Service Calls': 'सर्विस कॉल्स',
      'Revenue (₹)': 'आय (₹)',
      'Customer & SLA Rings': 'ग्राहक और SLA रिंग्स',
      'Total SLA': 'कुल SLA',
      'Live SLA & Operations Health': 'लाइव SLA और ऑपरेशंस स्वास्थ्य',
      'Live': 'लाइव',
      'Resolution Completion Rate': 'समाधान पूर्णता दर',
      'Active Technicians': 'सक्रिय टेक्नीशियन',
      'Stock Inventory Value': 'स्टॉक इन्वेंटरी मूल्य',
      'Inspect Detailed Filter Report': 'विस्तृत फ़िल्टर रिपोर्ट देखें',
      'Calls by Service Area': 'सर्विस एरिया के अनुसार कॉल्स',
      'Calls by Product / Category': 'प्रोडक्ट / श्रेणी के अनुसार कॉल्स',
      'Filter List': 'सूची फ़िल्टर करें',
      'Analytics & Service Detail Breakdown': 'एनालिटिक्स और सर्विस विवरण',
      'Un-Resolved Calls · Last 3 Days': 'लंबित कॉल्स · पिछले 3 दिन',
      'Un-Resolved Calls · Last 6 Days': 'लंबित कॉल्स · पिछले 6 दिन',
      'Un-Resolved Calls · Last 12 Days': 'लंबित कॉल्स · पिछले 12 दिन',
      'Un-Resolved Calls · 12+ Days': 'लंबित कॉल्स · 12+ दिन',
      'Water Service & Enterprise ERP': 'वाटर सर्विस और एंटरप्राइज ERP',
      'Select All Visible': 'सभी दिखाई देने वाले चुनें',
      'Bulk Allocate Technician': 'बल्क टेक्नीशियन असाइन करें',
      'Send Notification to Customer': 'ग्राहक को सूचना भेजें',
      'Show All Dates': 'सभी तारीखें दिखाएं',
      'Clear Date Filter': 'तारीख फ़िल्टर हटाएं',
      'Prev Month': 'पिछला महीना',
      'Next Month': 'अगला महीना',
      'AMC Service': 'AMC सर्विस',
      'Warranty Routine Service': 'वारंटी रूटीन सर्विस',
      'Allocated': 'असाइन हो गया',
      'Notified': 'सूचित किया गया',
      'Due Today': 'आज देय',
      'Scheduled': 'निर्धारित',
      'In Production': 'प्रोडक्शन में',
      'Workshop': 'वर्कशॉप',
      'All Service Plans (AMC + Warranty)': 'सभी सर्विस प्लान (AMC + वारंटी)',
      'All Appliance Categories': 'सभी उपकरण श्रेणियां',
      'All Areas': 'सभी क्षेत्र',
      'All Appliances': 'सभी उपकरण',
      'Mobile App + Email': 'मोबाइल ऐप + ईमेल',
      'Expand Map': 'मैप बड़ा करें',
      'Live Google Map — Route & Complaints': 'लाइव गूगल मैप — रूट और शिकायतें',
      'All Complaints, Search & 6-Digit OTP Verification': 'सभी शिकायतें, खोज और 6-अंकीय OTP सत्यापन',
      'Create New Service Ticket': 'नया सर्विस टिकट बनाएं',
      'Filter menu': 'मेनू खोजें',
      'Search': 'खोजें',
      'Reset': 'रीसेट',
      'View': 'देखें',
      'Edit': 'संपादित करें',
      'Save': 'सेव करें',
      'All': 'सभी',
      'Online': 'ऑनलाइन',
      'Offline': 'ऑफलाइन',
      'Unassigned': 'असाइन नहीं',
      'Today': 'आज',
      'Closed': 'बंद',
      'Sun': 'रवि', 'Mon': 'सोम', 'Tue': 'मंगल', 'Wed': 'बुध', 'Thu': 'गुरु', 'Fri': 'शुक्र', 'Sat': 'शनि',
      'January': 'जनवरी', 'February': 'फरवरी', 'March': 'मार्च', 'April': 'अप्रैल', 'May': 'मई', 'June': 'जून',
      'July': 'जुलाई', 'August': 'अगस्त', 'September': 'सितंबर', 'October': 'अक्टूबर', 'November': 'नवंबर', 'December': 'दिसंबर',
      'Completed Today': 'आज पूरा हुआ',
      'Complaint Dossier & Remarks': 'शिकायत डोजियर और टिप्पणियां',
      'Customer View & Step-by-Step Job Flow': 'कस्टमर व्यू और स्टेप-बाय-स्टेप जॉब फ्लो',
      'Live Complaints & Nearest Technician Dispatch Map': 'लाइव शिकायतें और नजदीकी टेक्नीशियन मैप',
      'Master Category': 'मास्टर श्रेणी',
      'Short Code / HSN': 'शॉर्ट कोड / HSN',
      'Master Entry Name': 'मास्टर एंट्री का नाम',
      'Add Master Entry': 'मास्टर एंट्री जोड़ें',
      'Save Product / Spare to Master': 'प्रोडक्ट / स्पेयर मास्टर में सेव करें',
      'Quick Workspace Launch': 'त्वरित वर्कस्पेस लॉन्च',
      'Live Dispatch Board': 'लाइव डिस्पैच बोर्ड',
      'Inventory & Employee Stock': 'इन्वेंटरी और कर्मचारी स्टॉक',
      'Services Calendar & AMC': 'सर्विस कैलेंडर और AMC',
      'Masters & CSV Import': 'मास्टर्स और CSV इम्पोर्ट',
      'Jobs & Complaints': 'जॉब और शिकायतें',
      'SLA overdue': 'SLA समय पार',
      'OTP: Verified': 'OTP: सत्यापित',
      'Due Svc': 'बकाया सर्विस',
      'Accepted': 'स्वीकृत',
      'Completed Jobs': 'पूर्ण जॉब',
      'Pending': 'लंबित',
      'Completed Jobs suffix': 'पूर्ण जॉब',
      'Pending suffix': 'लंबित',
      'Active suffix': 'सक्रिय',
      'OnlineTotalFmt': '{a} ऑनलाइन / {b} कुल',
      'TodayRoutesFmt': 'आज के रूट ({a})',
      'MapCaptionFmt': '{a} शिकायतें + {b} लाइव टेक्नीशियन पिन • गूगल मैप बड़ा करें',
      'No routes or complaints in filter.': 'फ़िल्टर में कोई रूट या शिकायत नहीं है।',
      'Tip: Click any month bar above to open its live Service & Revenue breakdown.': 'सुझाव: लाइव सर्विस और आय विवरण देखने के लिए ऊपर किसी भी महीने के बार पर क्लिक करें।',
      'AD Care': 'AD केयर',
      'AD Universe Customer': 'AD यूनिवर्स ग्राहक',
      'Home Water & Appliance Care': 'होम वाटर और उपकरण सेवा',
      'Pure Water & Effortless Appliance Care': 'शुद्ध पानी और आसान उपकरण देखभाल',
      'Continue to Sign In': 'साइन इन पर जाएं',
      'Welcome Back': 'वापसी पर स्वागत है',
      'Sign in with your Mobile Number and Easy Password.': 'अपने मोबाइल नंबर और आसान पासवर्ड से साइन इन करें।',
      'Mobile Number / Customer ID': 'मोबाइल नंबर / कस्टमर ID',
      'Sign In to AD Care': 'AD केयर में साइन इन करें',
      'Forgot Password / Reset via OTP?': 'पासवर्ड भूल गए / OTP से रीसेट करें?',
      'Reset Password via OTP': 'OTP द्वारा पासवर्ड रीसेट करें',
      'Send 6-Digit Reset OTP': '6-अंकीय रीसेट OTP भेजें',
      'Verify OTP & Update Password': 'OTP सत्यापित करें और पासवर्ड बदलें',
      'Home Care Overview': 'होम केयर ओवरव्यू',
      'Book Service': 'सर्विस बुक करें',
      'Active AMC Plan': 'सक्रिय AMC प्लान',
      'Active Product Warranty': 'सक्रिय प्रोडक्ट वारंटी',
      'Doorstep Appliance Care': 'डोरस्टेप उपकरण देखभाल',
      'Open Requests': 'सक्रिय अनुरोध',
      'Due Bills': 'बकाया बिल',
      'My Registered Appliances': 'मेरे रजिस्टर्ड उपकरण',
      'Upcoming Service & AMC Mobile Alerts': 'आगामी सर्विस और AMC मोबाइल अलर्ट',
      'Book Complaint': 'शिकायत दर्ज करें',
      'Approved Bills': 'स्वीकृत बिल',
      'Track & Bills': 'ट्रैक और बिल',
      'Pay Bills': 'बिल भुगतान',
      'Profile': 'प्रोफ़ाइल',
      'Pay UPI QR / Razorpay': 'UPI QR / रेज़रपे से भुगतान करें',
      'Mark All Read': 'सभी को पढ़ा हुआ मानें',
      'My Saved Addresses & Map Pins': 'मेरे सेव पते और मैप पिन',
      'Language, App & Support': 'भाषा, ऐप और सहायता',
      'Install AD Care Mobile App': 'AD केयर मोबाइल ऐप इंस्टॉल करें',
      'Update Profile': 'प्रोफ़ाइल अपडेट करें',
      'Full Name *': 'पूरा नाम *',
      'Full Name': 'पूरा नाम',
      'Email Address': 'ईमेल पता',
      'Saved Addresses & Map Location Pins': 'सेव किए गए पते और मैप लोकेशन पिन',
      'Manage Home, Office & Branch locations with GPS map pins.': 'GPS मैप पिन के साथ घर, ऑफिस और ब्रांच के पते प्रबंधित करें।',
      'Default': 'डिफ़ॉल्ट',
      'Book Complaint / Service Request': 'शिकायत / सेवा अनुरोध दर्ज करें',
      'Submit Service Ticket': 'सर्विस टिकट सबमिट करें',
      'Approved Bills': 'स्वीकृत बिल',
      'Booked': 'बुक हो गया',
      'Visit / Repair': 'विज़िट / रिपेयर',
      'Done': 'पूरा',
      'Completion OTP:': 'पूर्णता OTP:',
      'Assigned Specialist:': 'नियुक्त विशेषज्ञ:',
      'Open UPI App': 'UPI ऐप खोलें',
      'Copy UPI ID': 'UPI ID कॉपी करें',
      'Pay via Razorpay': 'रेज़रपे से भुगतान करें',
      'Submit Payment Reference': 'भुगतान संदर्भ सबमिट करें',
      'Service': 'सर्विस',
      'Home': 'होम',
      'Field Duty': 'फ़ील्ड ड्यूटी',
      'Field Team': 'फ़ील्ड टीम',
      'Start Duty / Punch In': 'ड्यूटी शुरू / पंच इन',
      'Punched In · Active': 'पंच इन · सक्रिय',
      'Punched In · Duty Active': 'पंच इन · ड्यूटी सक्रिय',
      'Tap Start Duty / Punch In to begin your shift.': 'अपनी शिफ्ट शुरू करने के लिए ड्यूटी शुरू / पंच इन दबाएं।',
      'Punch Out': 'पंच आउट',
      'Pending Accept': 'स्वीकृति बाकी',
      'Active Jobs': 'सक्रिय कार्य',
      'Completed Today': 'आज पूर्ण',
      'Assigned Complaints': 'असाइन की गई शिकायतें',
      'Select All': 'सभी चुनें',
      'Bulk Accept': 'बल्क स्वीकार करें',
      'Accept Complaint': 'शिकायत स्वीकार करें',
      'Open Customer View & Steps': 'ग्राहक विवरण व स्टेप्स खोलें',
      'Navigate': 'रास्ता देखें',
      'Commission Earnings': 'कमीशन आय',
      'Today, This Week & This Month total commission breakdown.': 'आज, इस सप्ताह और इस महीने का कुल कमीशन विवरण।',
      'Today': 'आज',
      'This Week': 'इस सप्ताह',
      'This Month': 'इस महीने',
      'Customer Name': 'ग्राहक का नाम',
      'Commission Amount': 'कमीशन राशि',
      'My Assigned Spare Parts Stock': 'मेरा असाइन स्पेयर पार्ट्स स्टॉक',
      'Live van/bag spare parts issued to you by Store/Admin.': 'स्टोर/एडमिन द्वारा आपको जारी किए गए लाइव स्पेयर पार्ट्स।',
      'Spare Part Approval Status': 'स्पेयर पार्ट स्वीकृति स्थिति',
      'Parts submitted on complaints awaiting or cleared by Office/Admin.': 'शिकायतों पर सबमिट किए गए पार्ट्स जो ऑफिस/एडमिन स्वीकृति के लिए हैं।',
      'App Language & Theme': 'ऐप भाषा और थीम',
      'Install AD Field Mobile App': 'AD फ़ील्ड मोबाइल ऐप इंस्टॉल करें',
      'Sign Out of AD Field': 'AD फ़ील्ड से साइन आउट करें',
      'Jobs': 'जॉब्स',
      'Earnings': 'कमीशन',
      'My Stock': 'मेरा स्टॉक',
      'Left': 'शेष',
      'Pending Approval:': 'स्वीकृति बाकी:',
      'Issued:': 'जारी:',
      'Units': 'यूनिट',
      'Pending': 'लंबित',
      'Jan': 'जन', 'Feb': 'फर', 'Mar': 'मार्च', 'Apr': 'अप्रै', 'Jun': 'जून', 'Jul': 'जुला', 'Aug': 'अग', 'Sep': 'सित', 'Oct': 'अक्टू', 'Nov': 'नवं', 'Dec': 'दिसं',
      'Hi,': 'नमस्ते,',
      'Book Service / Complaint': 'सर्विस / शिकायत बुक करें',
      'Book Service Complaint': 'सर्विस शिकायत बुक करें',
      'RO Purifier': 'RO प्यूरीफायर',
      'RO Purifiers': 'RO प्यूरीफायर',
      'Water Softener': 'वाटर सॉफ़्टनर',
      'Gas / Electric Geyser': 'गैस / इलेक्ट्रिक गीज़र',
      'Electric Geyser': 'इलेक्ट्रिक गीज़र',
      'Washing Machine': 'वॉशिंग मशीन',
      'Split AC': 'स्प्लिट AC',
      'AC Service': 'AC सर्विस',
      'UV + UF Purifier': 'UV + UF प्यूरीफायर',
      'Commercial RO Plant': 'कमर्शियल RO प्लांट',
      'Microwave Oven': 'माइक्रोवेव ओवन',
      'Refrigerator': 'रेफ्रिजरेटर',
      'General Service': 'सामान्य सर्विस',
      'RO Leakage': 'RO लीकेज',
      'Low Water Flow': 'कम पानी का बहाव',
      'Bad Taste / High TDS': 'खराब स्वाद / ज़्यादा TDS',
      'Pump / Motor Failure': 'पंप / मोटर खराब',
      'Not Heating': 'हीटिंग नहीं हो रही',
      'Routine PM Service': 'नियमित PM सर्विस',
      'New Installation': 'नया इंस्टॉलेशन',
      'Phone Call': 'फ़ोन कॉल',
      'Website': 'वेबसाइट',
      'IndiaMart': 'इंडियामार्ट',
      'Walk-In': 'वॉक-इन',
      'Reference': 'रेफरेंस',
      'Cash': 'नकद',
      'UPI': 'UPI',
      'Card': 'कार्ड',
      'Bank Transfer': 'बैंक ट्रांसफर',
      'Razorpay Link': 'रेज़रपे लिंक',
      'Travel': 'यात्रा',
      'Food': 'भोजन',
      'Spare Part': 'स्पेयर पार्ट',
      'Medical': 'मेडिकल',
      'Other': 'अन्य',
      'On the Way': 'रास्ते में',
      'En Route': 'रास्ते में',
      'Arrived': 'पहुंच गए',
      'In Repair': 'मरम्मत जारी',
      'Work Completed': 'कार्य पूर्ण',
      'OTP Verified': 'OTP सत्यापित',
      'Verified & Locked': 'सत्यापित और लॉक',
      'Verified & Closed': 'सत्यापित और बंद',
      'Reopen Ticket': 'टिकट फिर खोलें',
      'Pending Services': 'लंबित सेवाएं',
      'Keep Your Purifiers Running Pure': 'अपने प्यूरीफायर को शुद्ध और सुरक्षित रखें',
      'Schedule filter care or request urgent technician support in two taps.': 'दो टैप में फ़िल्टर सर्विस शेड्यूल करें या तुरंत टेक्नीशियन बुलाएं।',
      'Valid until': 'वैधता तिथि',
      'Warranty valid until': 'वारंटी वैधता',
      'Visits': 'विज़िट',
      'Appliances': 'उपकरण',
      'Care Ready': 'सर्विस के लिए तैयार',
      'Primary Home': 'मुख्य घर',
      'Primary Address': 'मुख्य पता',
      'Add New': 'नया जोड़ें',
      'Alerts': 'अलर्ट',
      'You are all caught up. We will remind you before scheduled maintenance visits.': 'सभी अलर्ट पूरे हैं। अगली नियमित सर्विस से पहले हम आपको याद दिलाएंगे।',
      'No appliances registered yet': 'अभी कोई उपकरण रजिस्टर नहीं है',
      'Add your RO purifier or appliance for faster 1-tap service.': 'तेज़ 1-टैप सर्विस के लिए अपना RO प्यूरीफायर या उपकरण जोड़ें।',
      '+ Register Appliance': '+ उपकरण रजिस्टर करें',
      '1. Saved Service Address (with Map Pin) *': '1. सेव किया गया सर्विस पता (मैप पिन सहित) *',
      '2. Registered Appliance (at Selected Address)': '2. रजिस्टर्ड उपकरण (चुने गए पते पर)',
      '3. Issue / Service Category *': '3. समस्या / सर्विस श्रेणी *',
      'General Service / Select Appliance...': 'सामान्य सर्विस / उपकरण चुनें...',
      'Pin synced with selected address': 'चुने गए पते के साथ पिन सिंक है',
      'Edit / Add Address': 'पता बदलें / जोड़ें',
      'Preferred Date': 'पसंदीदा तारीख',
      'Preferred Time': 'पसंदीदा समय',
      '4. Optional Problem Photo': '4. समस्या की फ़ोटो (वैकल्पिक)',
      'Additional Notes (Optional)': 'अतिरिक्त विवरण (वैकल्पिक)',
      'Optional note (issue dropdown saved automatically)': 'वैकल्पिक नोट (समस्या अपने आप सेव होगी)',
      'Choose your Saved Address, Appliance & Issue with optional photo.': 'अपना सेव पता, उपकरण और समस्या चुनें (फ़ोटो वैकल्पिक)।',
      'Register My Appliance': 'मेरा उपकरण रजिस्टर करें',
      'Link product brand, model, warranty date & installation address.': 'प्रोडक्ट ब्रांड, मॉडल, वारंटी तारीख और पता जोड़ें।',
      'Installed at Saved Address *': 'इंस्टॉलेशन पता *',
      'Default Primary Address': 'डिफ़ॉल्ट मुख्य पता',
      'Pick Catalog Product (Optional)': 'कैटलॉग प्रोडक्ट चुनें (वैकल्पिक)',
      'Keep current / Manual Model...': 'मैन्युअल मॉडल दर्ज करें...',
      'Brand *': 'ब्रांड *',
      'Appliance Name / Model *': 'उपकरण का नाम / मॉडल *',
      'Serial Number': 'सीरियल नंबर',
      'Purchase Date': 'खरीद की तारीख',
      'Appliance Photo': 'उपकरण की फ़ोटो',
      'Register Appliance': 'उपकरण रजिस्टर करें',
      'Complaints': 'शिकायतें',
      'No complaints logged yet.': 'अभी कोई शिकायत दर्ज नहीं है।',
      'Book First Service Request': 'पहली सर्विस बुक करें',
      'Live updates active': 'लाइव अपडेट चालू',
      'Details': 'विवरण',
      'Compact Table View & OTP List': 'संक्षिप्त तालिका और OTP सूची',
      'No office-approved final invoices issued yet.': 'अभी कोई स्वीकृत अंतिम बिल जारी नहीं हुआ है।',
      'Total': 'कुल',
      'Balance Due': 'बकाया राशि',
      'Receipt / PDF': 'रसीद / PDF',
      'Saved Addresses': 'सेव किए गए पते',
      'Pay Approved Bill Online': 'स्वीकृत बिल ऑनलाइन चुकाएं',
      'Service Request Details': 'सेवा अनुरोध विवरण',
      'Step 1: Accept a job to unlock Customer Address, Mobile, Map, Spare Parts, QR & OTP.': 'चरण 1: ग्राहक का पता, मोबाइल, मैप, पार्ट्स, QR और OTP अनलॉक करने के लिए जॉब स्वीकार करें।',
      'No active assigned complaints right now.': 'अभी कोई सक्रिय असाइन शिकायत नहीं है।',
      'Accept complaint to view phone, address, navigation, parts & OTP': 'फ़ोन, पता, नेविगेशन, पार्ट्स और OTP देखने के लिए शिकायत स्वीकार करें',
      'Verified & closed today — automatically clears from this list tomorrow.': 'आज सत्यापित और बंद — कल इस सूची से अपने आप हट जाएगा।',
      'No complaints completed today yet.': 'आज अभी कोई शिकायत पूरी नहीं हुई है।',
      'My Custom Assembly Tasks': 'मेरे कस्टम असेंबली कार्य',
      'No commission credited yet.': 'अभी कोई कमीशन क्रेडिट नहीं हुआ है।',
      'No spare parts currently issued to your Technician Stock.': 'आपके टेक्नीशियन स्टॉक में अभी कोई स्पेयर पार्ट जारी नहीं है।',
      'No spare part submissions yet.': 'अभी कोई स्पेयर पार्ट अनुरोध नहीं है।',
      'Tech Customer View & 5-Step Flow': 'टेक ग्राहक विवरण और 5-चरणीय प्रक्रिया',
      'Step 1 · Tech Customer View': 'चरण 1 · ग्राहक विवरण',
      'Step 2 · Status Update': 'चरण 2 · स्थिति अपडेट',
      'Step 3 · Technician Stock Spare Parts & Service Fee': 'चरण 3 · टेक्नीशियन स्टॉक पार्ट्स और सर्विस शुल्क',
      'Step 4 · Payment & Dynamic Bill UPI QR': 'चरण 4 · भुगतान और डायनामिक बिल UPI QR',
      'Step 5 · 6-Digit OTP Verification & Close': 'चरण 5 · 6-अंकीय OTP सत्यापन और समापन',
      'Final Step': 'अंतिम चरण',
      'Google Map Navigation': 'गूगल मैप नेविगेशन',
      'Save Note': 'नोट सेव करें',
      'Select from My Stock *': 'मेरे स्टॉक से चुनें *',
      'Select Spare Part from My Stock...': 'मेरे स्टॉक से स्पेयर पार्ट चुनें...',
      'Qty *': 'मात्रा *',
      'Add Part & Send for Approval': 'पार्ट जोड़ें और स्वीकृति के लिए भेजें',
      'No spare parts currently available in your Technician Stock. Ask Store/Admin to issue parts if needed.': 'आपके टेक्नीशियन स्टॉक में अभी पार्ट्स नहीं हैं। जरूरत होने पर स्टोर/एडमिन से मांगें।',
      'Submit Service Fee for Approval': 'सर्विस शुल्क स्वीकृति के लिए भेजें',
      'Generate Razorpay Link': 'रेज़रपे लिंक बनाएं',
      'Mark UPI Paid': 'UPI भुगतान दर्ज करें',
      'Ready to Collect': 'संग्रह के लिए तैयार',
      'Company UPI ID:': 'कंपनी UPI ID:',
      'Bill Remark:': 'बिल रिमार्क:',
      'Approved/Pending Parts:': 'स्वीकृत/लंबित पार्ट्स:',
      'Service Charge (₹ — sends for Office Approval)': 'सर्विस शुल्क (₹ — ऑफिस स्वीकृति के लिए)',
      'Total Payable:': 'कुल देय राशि:',
      'Enter Customer 6-Digit OTP *': 'ग्राहक का 6-अंकीय OTP दर्ज करें *',
      '6-digit OTP from customer': 'ग्राहक से प्राप्त 6-अंकीय OTP',
      'Verify 6-Digit OTP & Close Job': '6-अंकीय OTP सत्यापित करें और जॉब बंद करें',
      'Complaint verified & closed today.': 'शिकायत आज सत्यापित होकर बंद हो गई है।',
      'Mobile:': 'मोबाइल:',
      'Address:': 'पता:',
      'Appliance:': 'उपकरण:',
      'Issue:': 'समस्या:',
      'Work Note:': 'कार्य नोट:',
      'Parts Used:': 'इस्तेमाल किए गए पार्ट्स:',
      'Uploaded Problem Photo:': 'अपलोड की गई समस्या फ़ोटो:',
      '6-Digit Customer OTP:': 'ग्राहक का 6-अंकीय OTP:',
      'Technician Internal Remark:': 'टेक्नीशियन आंतरिक टिप्पणी:',
      'Timeline & Messages:': 'समयरेखा और संदेश:',
      'No messages yet.': 'अभी कोई संदेश नहीं है।',
      'To Customer': 'ग्राहक को',
      'Internal Tech Remark': 'आंतरिक टेक टिप्पणी',
      'Message Service Team': 'सर्विस टीम को संदेश भेजें',
      'Send Message': 'संदेश भेजें',
      'Send Status Message to Customer': 'ग्राहक को स्थिति संदेश भेजें',
      'Send Customer Message': 'ग्राहक को संदेश भेजें',
      'Internal Remark for Technician': 'टेक्नीशियन के लिए आंतरिक टिप्पणी',
      'Save Technician Remark': 'टेक्नीशियन टिप्पणी सेव करें',
      'Description:': 'विवरण:',
      'Customer:': 'ग्राहक:',
      'Assign Technician': 'टेक्नीशियन असाइन करें',
      'Assign': 'असाइन करें',
      'Expand Map ↗': 'मैप बड़ा करें ↗',
      'Live Google Map — Route & Complaints': 'लाइव गूगल मैप — रूट और शिकायतें',
      'Technician (Filtered by Category Specialization)': 'टेक्नीशियन (श्रेणी विशेषज्ञता के अनुसार)',
      'Ticket No.': 'टिकट नंबर',
      'Customer': 'ग्राहक',
      'Area': 'इलाका',
      'Priority': 'प्राथमिकता',
      'Action': 'कार्रवाई',
      'Reset': 'रीसेट',
      'Update': 'अपडेट',
      'Msgs': 'संदेश',
      'Critical': 'अति आवश्यक',
      'High': 'उच्च',
      'Medium': 'मध्यम',
      'Low': 'सामान्य',
      'Zone': 'क्षेत्र',
      'MRP': 'MRP',
      'Collected:': 'प्राप्त:',
      'SLA:': 'SLA:',
      'Filter menu...': 'मेनू खोजें...',
      'Sign In to Portal': 'पोर्टल में साइन इन करें',
      'Company Code (Optional)': 'कंपनी कोड (वैकल्पिक)',
      'Mobile / Username / Email': 'मोबाइल / यूज़रनेम / ईमेल',
      'Password': 'पासवर्ड',
      'Sign In with Email OTP': 'ईमेल OTP से साइन इन करें',
      'Forgot Password?': 'पासवर्ड भूल गए?',
      '6-Digit Email OTP Verification': '6-अंकीय ईमेल OTP सत्यापन',
      'Category Match': 'श्रेणी मिलान',
      'Other Cat': 'अन्य श्रेणी',
      'Address / Area:': 'पता / इलाका:',
      'Open Pin in Google Maps ↗': 'गूगल मैप में खोलें ↗',
      'No GPS ping yet': 'अभी GPS पिंग नहीं',
      'km away': 'किमी दूर',
      'No matching options': 'कोई विकल्प नहीं मिला',
      'Search options...': 'विकल्प खोजें...',
      '1. Accepted': '1. स्वीकृत',
      '2. Status': '2. स्थिति',
      '3. Tech Stock & Fee': '3. स्टॉक व शुल्क',
      '4. Bill UPI QR': '4. बिल UPI QR',
      '5. OTP & Close': '5. OTP और समापन',
      'Work note / technical findings...': 'कार्य नोट / तकनीकी जांच...',
      'Spare parts deduct only from your assigned': 'स्पेयर पार्ट्स केवल आपके असाइन किए गए',
      'after Office/Admin approval. Service charge:': 'से ऑफिस/एडमिन स्वीकृति के बाद घटेंगे। सर्विस शुल्क:',
      'Ready': 'तैयार',
      'No spare parts added yet for this job.': 'इस जॉब के लिए अभी कोई स्पेयर पार्ट नहीं जोड़ा गया है।',
      'Loading Tech Customer View & Job Workflow...': 'ग्राहक विवरण और कार्य प्रक्रिया लोड हो रही है...',
      'Step 1 Required:': 'चरण 1 आवश्यक:',
      'Tickets': 'टिकट',
      'Pay & Bills': 'भुगतान और बिल',
      'My Complaints': 'मेरी शिकायतें',
      'Service Tickets & OTP Progress': 'सर्विस टिकट और OTP प्रगति',
      'Notifications & Reminders': 'सूचनाएं और रिमाइंडर',
      'Appliance Service History': 'उपकरण सर्विस इतिहास',
      'Active Service Tickets': 'सक्रिय सर्विस टिकट',
      'Outstanding / Due Bill': 'बकाया बिल राशि',
      'Track Tickets': 'टिकट ट्रैक करें',
      'Pay Now': 'अभी भुगतान करें',
      'Pay Due Now': 'बकाया भुगतान करें',
      'All Bills': 'सभी बिल',
      'All Paid': 'सभी भुगतान पूर्ण',
      'All Settled': 'कोई बकाया नहीं',
      'Rate Your Recent Service Visit': 'अपनी हालिया सर्विस को रेटिंग दें',
      'Rate Tech': 'टेक्निशियन रेट करें',
      'Rating Pending': 'रेटिंग बाकी',
      'My Appliances': 'मेरे उपकरण',
      'History': 'इतिहास',
      'Service': 'सर्विस',
      'Back': 'वापस',
      'Upcoming Service Reminder & AMC Alerts': 'आगामी सर्विस रिमाइंडर और AMC अलर्ट',
      'No open tickets right now.': 'अभी कोई खुला टिकट नहीं है।',
      'No active service tickets found.': 'कोई सक्रिय सर्विस टिकट नहीं मिला।',
      'No complaints logged yet.': 'अभी तक कोई शिकायत दर्ज नहीं है।',
      'Outstanding Balance Due': 'कुल बकाया राशि',
      'Assigned Technician': 'नियुक्त टेक्निशियन',
      'Completion Timestamp': 'कार्य पूर्ण समय',
      'Issue Resolved': 'समस्या समाधान',
      'Work Performed / Technical Resolution:': 'किया गया कार्य / तकनीकी समाधान:',
      'Materials & Spare Parts Used:': 'उपयोग किए गए स्पेयर पार्ट्स व सामग्री:',
      'Mandatory Technician Rating (Required Before Closing)': 'अनिवार्य टेक्निशियन रेटिंग (बंद करने से पहले आवश्यक)',
      'Submit Mandatory Review': 'अनिवार्य समीक्षा सबमिट करें',
      'Share Your 5-Star Experience on Google Reviews': 'Google Reviews पर अपना 5-स्टार अनुभव साझा करें',
      'Post on Google Reviews': 'Google Reviews पर पोस्ट करें',
      'Close Summary': 'सारांश बंद करें',
      'Subscription Expired': 'सदस्यता समाप्त हो गई है',
      'Tenant Access Restricted': 'किरायेदार पोर्टल एक्सेस प्रतिबंधित',
      'Go to Your Company Workspace': 'अपने कंपनी कार्यक्षेत्र पर जाएँ',
      'Search company name, code or owner email…': 'कंपनी का नाम, कोड या मालिक का ईमेल खोजें…',
      'Primary Brand Color': 'प्राथमिक ब्रांड रंग',
      'Accent Brand Color': 'एक्सेंट ब्रांड रंग',
      'Company White-Label Logo URL': 'कंपनी व्हाइट-लेबल लोगो URL',
      'Promotional Offer Banner (Customer App)': 'प्रमोशनल ऑफर बैनर (ग्राहक ऐप)',
      'App Promo Banners & Offers': 'ऐप प्रोमो बैनर व ऑफर',
      'Target Audience Customer': 'लक्षित ग्राहक',
      'All Customers (Company-Wide)': 'सभी ग्राहक (पूरी कंपनी)',
      'CTA Button Label': 'बटन टेक्स्ट',
      'CTA Screen Action': 'बटन स्क्रीन एक्शन',
      'Banner Accent Theme': 'बैनर रंग थीम',
      'Promotional Offer Subtitle / Description': 'ऑफर उपशीर्षक / विवरण',
      'Google Review Redirect URL (4–5 Star Customer Rating)': 'Google रिव्यू रीडायरेक्ट लिंक (4-5 स्टार ग्राहक रेटिंग)',
      'Purchased': 'खरीद तिथि',
      'Warranty Until': 'वारंटी वैधता',
      'Past Visits': 'पिछली विजिट',
      'Work Performed:': 'किया गया कार्य:',
      'Technician:': 'टेक्निशियन:',
      'Details': 'विवरण',
      'Appliance & Issue': 'उपकरण और समस्या',
      'Area / Zone': 'इलाका / ज़ोन',
      'Call technician': 'टेक्नीशियन को कॉल करें',
      'Close': 'बंद करें',
      'Completion': 'पूर्णता',
      'Customer (360)': 'ग्राहक (360)',
      'Date range filters': 'तारीख़ सीमा फ़िल्टर',
      'Filter by Appliance or Category': 'उपकरण या श्रेणी के अनुसार फ़िल्टर करें',
      'Filter by Area': 'इलाके के अनुसार फ़िल्टर करें',
      'Filter complaints by status': 'स्थिति के अनुसार शिकायतें फ़िल्टर करें',
      'Filter technicians': 'टेक्नीशियन फ़िल्टर करें',
      'From Date': 'प्रारंभ तिथि',
      'Google Map Preview': 'Google मैप पूर्वावलोकन',
      'No complaints recorded yet.': 'अभी तक कोई शिकायत दर्ज नहीं हुई है।',
      'OTP:': 'OTP:',
      'OTP: Awaiting': 'OTP: प्रतीक्षित',
      'Open full-screen interactive Google dispatch map': 'पूर्ण-स्क्रीन इंटरैक्टिव Google डिस्पैच मैप खोलें',
      'Parts logged': 'पार्ट्स दर्ज',
      'Scheduled jobs completed': 'शेड्यूल किए गए कार्य पूर्ण',
      'Search any complaint below by ticket no., customer, mobile, area or issue, open Customer 360, or verify 6-digit OTP directly.': 'नीचे टिकट नं., ग्राहक, मोबाइल, इलाका या समस्या से कोई भी शिकायत खोजें, ग्राहक 360 खोलें, या सीधे 6-अंकीय OTP सत्यापित करें।',
      'Search complaints': 'शिकायतें खोजें',
      'Search ticket, customer, mobile…': 'टिकट, ग्राहक, मोबाइल खोजें…',
      'Status & 6-Digit OTP': 'स्थिति और 6-अंकीय OTP',
      'Technician': 'टेक्नीशियन',
      'Tickets by status': 'स्थिति के अनुसार टिकट',
      'To Date': 'अंतिम तिथि',
      'Update / Verify OTP': 'अपडेट / OTP सत्यापित करें',
      '6-Digit Login OTP': '6-अंकीय लॉगिन OTP',
      'AD Care Welcome Splash': 'AD Care स्वागत स्क्रीन',
      'AD Care · Home Water & Appliance Care': 'AD Care · होम वॉटर और उपकरण देखभाल',
      'Address Label': 'पता लेबल',
      'App Language': 'ऐप भाषा',
      'Back to Password Sign In': 'पासवर्ड साइन इन पर वापस जाएं',
      'Back to Sign In': 'साइन इन पर वापस जाएं',
      'Book': 'बुक करें',
      'Call Customer Support:': 'ग्राहक सहायता को कॉल करें:',
      'City': 'शहर',
      'Complete Street / Flat / Society Address': 'पूरा गली / फ्लैट / सोसाइटी पता',
      'Confirm New Password': 'नया पासवर्ड पुष्टि करें',
      'Country': 'देश',
      'Create new easy password': 'नया आसान पासवर्ड बनाएं',
      'Customer App Navigation': 'ग्राहक ऐप नेविगेशन',
      'Customer Home Appliance Care': 'ग्राहक घरेलू उपकरण देखभाल',
      'Enter 10-digit mobile number or ID': '10-अंकीय मोबाइल नंबर या ID दर्ज करें',
      'Enter 6-digit OTP': '6-अंकीय OTP दर्ज करें',
      'Featured Offers': 'विशेष ऑफर',
      'Have a Company Code? (Optional)': 'क्या आपके पास कंपनी कोड है? (वैकल्पिक)',
      'Issue': 'समस्या',
      'Live complaint log': 'लाइव शिकायत लॉग',
      'Map Pin Latitude': 'मैप पिन अक्षांश',
      'Map Pin Longitude': 'मैप पिन देशांतर',
      'Mobile Number or Registered Email': 'मोबाइल नंबर या पंजीकृत ईमेल',
      'My Profile': 'मेरी प्रोफ़ाइल',
      'New Password (Min 6 Chars)': 'नया पासवर्ड (न्यूनतम 6 अक्षर)',
      'Next Offer': 'अगला ऑफर',
      'Notifications': 'सूचनाएं',
      'OTP': 'OTP',
      'Office': 'ऑफिस',
      'Open': 'खुला',
      'Optional S/N': 'वैकल्पिक सीरियल नंबर',
      'Pin': 'पिन',
      'Pincode': 'पिनकोड',
      'Previous Offer': 'पिछला ऑफर',
      'Pure Water & Appliance Care': 'शुद्ध जल और उपकरण देखभाल',
      'Pure Water & Home Appliance Care': 'शुद्ध जल और घरेलू उपकरण देखभाल',
      'Re-enter new password': 'नया पासवर्ड फिर से दर्ज करें',
      'Receive a instant 6-digit login code on your registered email via company SMTP.': 'कंपनी SMTP के माध्यम से अपने पंजीकृत ईमेल पर तुरंत 6-अंकीय लॉगिन कोड प्राप्त करें।',
      'Registered Mobile Number or Email': 'पंजीकृत मोबाइल नंबर या ईमेल',
      'Save Address & Pin': 'पता और पिन सहेजें',
      'Select any appliance from Home to view service history and spare parts used.': 'सर्विस इतिहास और उपयोग किए गए स्पेयर पार्ट्स देखने के लिए होम से कोई भी उपकरण चुनें।',
      'Send 6-Digit Login OTP': '6-अंकीय लॉगिन OTP भेजें',
      'Service Status Progress': 'सर्विस स्थिति प्रगति',
      'Set as Default Address': 'डिफ़ॉल्ट पते के रूप में सेट करें',
      'Shop / Branch': 'दुकान / शाखा',
      'Show or hide password': 'पासवर्ड दिखाएं या छिपाएं',
      'Sign In via Email OTP': 'ईमेल OTP द्वारा साइन इन करें',
      'Sign Out of AD Care': 'AD Care से साइन आउट करें',
      'State': 'राज्य',
      'Track live service visits, inspect AMC coverage, download approved GST bills & book doorstep support in seconds.': 'लाइव सर्विस विज़िट ट्रैक करें, AMC कवरेज जांचें, स्वीकृत GST बिल डाउनलोड करें और सेकंडों में डोरस्टेप सहायता बुक करें।',
      'Verify OTP & Sign In': 'OTP सत्यापित करें और साइन इन करें',
      'Verify the 6-digit code sent to your registered email or mobile alert.': 'अपने पंजीकृत ईमेल या मोबाइल अलर्ट पर भेजा गया 6-अंकीय कोड सत्यापित करें।',
      'Welcome Splash': 'स्वागत स्क्रीन',
      'WhatsApp Support Desk': 'WhatsApp सहायता डेस्क',
      '6-Digit Email OTP': '6-अंकीय ईमेल OTP',
      'AD Field': 'AD Field',
      'AD Field Welcome Splash': 'AD Field स्वागत स्क्रीन',
      'AD Field · Fresh Water Specialist App': 'AD Field · फ्रेश वॉटर स्पेशलिस्ट ऐप',
      'Back to Field Sign In': 'फील्ड साइन इन पर वापस जाएं',
      'Continue to Field Sign In': 'फील्ड साइन इन पर आगे बढ़ें',
      'Create new field password': 'नया फील्ड पासवर्ड बनाएं',
      'Enter tech username, email or mobile': 'टेक यूज़रनेम, ईमेल या मोबाइल दर्ज करें',
      'Enter tech username, mobile or email': 'टेक यूज़रनेम, मोबाइल या ईमेल दर्ज करें',
      'Enter your field password': 'अपना फील्ड पासवर्ड दर्ज करें',
      'Field Team Sign In': 'फील्ड टीम साइन इन',
      'Filter Commission List': 'कमीशन सूची फ़िल्टर करें',
      'Forgot Password / Reset OTP?': 'पासवर्ड भूल गए / रीसेट OTP?',
      'New Password (Min 8 Chars)': 'नया पासवर्ड (न्यूनतम 8 अक्षर)',
      'Open Active Job Steps': 'सक्रिय जॉब चरण खोलें',
      'Punch in for daily duty, navigate to doorstep jobs, log assigned spare parts, collect exact UPI QR payments & verify 6-digit OTPs.': 'दैनिक ड्यूटी के लिए पंच इन करें, डोरस्टेप जॉब पर नेविगेट करें, आवंटित स्पेयर पार्ट्स दर्ज करें, सटीक UPI QR भुगतान एकत्र करें और 6-अंकीय OTP सत्यापित करें।',
      'Send 6-Digit Email OTP': '6-अंकीय ईमेल OTP भेजें',
      'Sign In to Field App': 'फील्ड ऐप में साइन इन करें',
      'Smart Field Dispatch & Instant Job Closure': 'स्मार्ट फील्ड डिस्पैच और तुरंत जॉब समाप्ति',
      'Technician App Navigation': 'टेक्नीशियन ऐप नेविगेशन',
      'Technician Email OTP': 'टेक्नीशियन ईमेल OTP',
      'Technician Field Portal': 'टेक्नीशियन फील्ड पोर्टल',
      'Technician ID / Mobile / Username': 'टेक्नीशियन ID / मोबाइल / यूज़रनेम',
      'Technician Username, Mobile or Email': 'टेक्नीशियन यूज़रनेम, मोबाइल या ईमेल',
      'Verify OTP & Continue': 'OTP सत्यापित करें और जारी रखें',
      'Verify the 6-digit OTP sent to your registered email address.': 'अपने पंजीकृत ईमेल पते पर भेजा गया 6-अंकीय OTP सत्यापित करें।',
      'AD Universe': 'AD Universe',
      'AD Universe home': 'AD Universe होम',
      'Close navigation': 'नेविगेशन बंद करें',
      'Portal sign in': 'पोर्टल साइन इन',
      'Product navigation': 'उत्पाद नेविगेशन',
      'Site navigation': 'साइट नेविगेशन',
      'Portal Access': 'पोर्टल एक्सेस',
      'WordPress Login': 'WordPress लॉगिन',
      'Water Purifier': 'वॉटर प्यूरीफायर',
      'RO Water Purifier': 'RO वॉटर प्यूरीफायर',
      'Alkaline RO Purifier': 'अल्कलाइन RO प्यूरीफायर',
      'Air Conditioner': 'एयर कंडीशनर',
      'Window AC': 'विंडो AC',
      'Geyser': 'गीज़र',
      'Gas Geyser': 'गैस गीज़र',
      'Water Cooler': 'वॉटर कूलर',
      'Water Dispenser': 'वॉटर डिस्पेंसर',
      'Chimney': 'चिमनी',
      'Kitchen Chimney': 'किचन चिमनी',
      'Filter Change': 'फिल्टर बदलाव',
      'Membrane Replacement': 'मेम्ब्रेन बदलाव',
      'Leakage Repair': 'लीकेज मरम्मत',
      'TDS Issue': 'TDS समस्या',
      'No Power': 'पावर नहीं आ रहा',
      '(Offline)': '(ऑफ़लाइन)',
      '(Online)': '(ऑनलाइन)',
      '+ Add Appliance': '+ उपकरण जोड़ें',
      'AD Universe · Tax Invoice': 'AD Universe · टैक्स इनवॉइस',
      'AMC:': 'AMC:',
      'Actions': 'कार्रवाई',
      'Active Paid': 'सक्रिय भुगतान',
      'All Categories': 'सभी श्रेणियां',
      'All Dates': 'सभी तारीखें',
      'All Months': 'सभी महीने',
      'All Statuses': 'सभी स्थितियां',
      'Already Paid via UPI? Submit 12-Digit UTR / Ref #': 'UPI से भुगतान कर दिया? 12-अंकीय UTR / संदर्भ # सबमिट करें',
      'Appliance': 'उपकरण',
      'Assembly Checkpoints': 'असेंबली जांच बिंदु',
      'Category & Issue': 'श्रेणी और समस्या',
      'Category & Serial': 'श्रेणी और सीरियल',
      'Click details for full breakdown': 'पूरे विवरण के लिए विवरण पर क्लिक करें',
      'Complete Street / House / Shop Address': 'पूरा गली / मकान / दुकान पता',
      'Completed / Closed': 'पूर्ण / बंद',
      'Copy ID & Password': 'ID और पासवर्ड कॉपी करें',
      'Could not load appliance history.': 'उपकरण इतिहास लोड नहीं हो सका।',
      'Could not load complaint details.': 'शिकायत विवरण लोड नहीं हो सका।',
      'Customer Login Ready': 'ग्राहक लॉगिन तैयार',
      'Customer Technician Rating:': 'ग्राहक टेक्नीशियन रेटिंग:',
      'Delete': 'हटाएं',
      'GPS Pin': 'GPS पिन',
      'Grand Total:': 'कुल योग:',
      'Inspect': 'जांचें',
      'Invoice No:': 'इनवॉइस नं.:',
      'Live Technicians Hidden': 'लाइव टेक्नीशियन छिपे हुए',
      'Loading complete appliance service history...': 'पूर्ण उपकरण सर्विस इतिहास लोड हो रहा है...',
      'Loading service breakdown & messages...': 'सर्विस विवरण और संदेश लोड हो रहे हैं...',
      'Map Latitude': 'मैप अक्षांश',
      'Map Longitude': 'मैप देशांतर',
      'Map Pin:': 'मैप पिन:',
      'No complaint pins match this Date / Area / Category filter.': 'इस तारीख़ / इलाका / श्रेणी फ़िल्टर से कोई शिकायत पिन मेल नहीं खाता।',
      'No components listed.': 'कोई घटक सूचीबद्ध नहीं।',
      'No past complaints or service visits recorded for this appliance yet.': 'इस उपकरण के लिए अभी तक कोई पिछली शिकायत या सर्विस विज़िट दर्ज नहीं हुई है।',
      'Open Month Breakdown': 'माह विवरण खोलें',
      '360 View': '360 दृश्य',
      'Accounts & GSTR': 'खाते और GSTR',
      'Activate': 'सक्रिय करें',
      'Activate Member': 'सदस्य सक्रिय करें',
      'Active Customers': 'सक्रिय ग्राहक',
      'Add CRM Lead': 'CRM लीड जोड़ें',
      'Add Inventory SKU': 'इन्वेंटरी SKU जोड़ें',
      'Add Supplier': 'सप्लायर जोड़ें',
      'Add Technician': 'टेक्नीशियन जोड़ें',
      'Address Line 1': 'पता पंक्ति 1',
      'All Appliances / Issues': 'सभी उपकरण / समस्याएं',
      'All Complaints & OTP': 'सभी शिकायतें और OTP',
      'All Complaints & OTP Queue': 'सभी शिकायतें और OTP कतार',
      '1 Year (12 Months)': '1 वर्ष (12 महीने)',
      '2 Years (24 Months)': '2 वर्ष (24 महीने)',
      '3 Years (36 Months)': '3 वर्ष (36 महीने)',
      '6 Months': '6 महीने',
      '12 Months': '12 महीने',
      '24 Months': '24 महीने',
      '1 Year (12 Months Warranty)': '1 वर्ष (12 महीने की वारंटी)',
      '2 Years (24 Months Warranty)': '2 वर्ष (24 महीने की वारंटी)',
      '3 Years (36 Months Warranty)': '3 वर्ष (36 महीने की वारंटी)',
      '6 Months Warranty': '6 महीने की वारंटी',
      '10-Digit Mobile': '10-अंकीय मोबाइल',
      '10-digit mobile': '10-अंकीय मोबाइल',
      'Add Address': 'पता जोड़ें',
      'New Custom Role': 'नई कस्टम भूमिका',
      'New Company': 'नई कंपनी',
      'Admin': 'एडमिन',
      'Staff': 'स्टाफ',
      'Settings': 'सेटिंग्स',
      'Reports': 'रिपोर्ट',
      'Cancel': 'रद्द करें',
      'Submit': 'सबमिट करें',
      'Filter': 'फ़िल्टर',
      'Export CSV': 'CSV निर्यात करें',
      'Download': 'डाउनलोड करें',
      'All Branches (Consolidated HQ)': 'सभी शाखाएं (समेकित HQ)',
      'Branches & HQ Hierarchy': 'शाखाएं और HQ पदानुक्रम',
      'Inter-Branch Stock Transfer': 'अंतर-शाखा स्टॉक ट्रांसफर',
      'Stock Movement Ledger': 'स्टॉक मूवमेंट लेजर',
      'Immutable Stock Movement Audit Ledger': 'अपरिवर्तनीय स्टॉक मूवमेंट ऑडिट लेजर',
      'Branch Code (Auto if blank)': 'शाखा कोड (खाली होने पर स्वतः)',
      'Branch Code (Auto-resolved if blank)': 'शाखा कोड (खाली होने पर स्वतः)',
      'Assign Branch *': 'शाखा असाइन करें *',
      'Stock Branch / Store *': 'स्टॉक शाखा / स्टोर *',
      'Assigned Branch *': 'असाइन की गई शाखा *',
      'Source Branch *': 'स्रोत शाखा *',
      'Destination Branch *': 'गंतव्य शाखा *',
      'Transfer Qty *': 'ट्रांसफर मात्रा *',
      'Dispatch Stock Transfer (In-Transit)': 'स्टॉक ट्रांसफर भेजें (रास्ते में)',
      'Accept / Receive': 'स्वीकार / प्राप्त करें',
      'Create / Update Company Branch': 'कंपनी शाखा बनाएं / अपडेट करें',
      'Save Branch Details': 'शाखा विवरण सहेजें',
      'MAIN / HQ': 'मुख्य / HQ',
      'Sub-Branch': 'उप-शाखा',
      'Book Screen': 'बुकिंग स्क्रीन',
      'Banner Style': 'बैनर स्टाइल',
      'Warm Terracotta': 'वॉर्म टेराकोटा',
      'Ocean Teal': 'ओशन टील',
      'Royal Indigo': 'रॉयल इंडिगो',
      'Fresh Emerald': 'फ्रेश एमराल्ड',
      'Image URL (optional)': 'इमेज URL (वैकल्पिक)',
      'Switch Bill to Pay:': 'भुगतान के लिए बिल चुनें:',
      'Close Summary': 'सारांश बंद करें',
      'Post on Google Reviews': 'Google रिव्यू पर पोस्ट करें',
      'Rating Pending': 'रेटिंग लंबित',
      'Link Previous / Original Complaint (Repeat Call)': 'पिछली / मूल शिकायत लिंक करें (रिपीट कॉल)',
      'Link Previous / Original Complaint (Optional — Repeat Issue)': 'पिछली / मूल शिकायत लिंक करें (वैकल्पिक — दोबारा समस्या)',
      'Tech Categories (Linked to Master Appliance Categories)': 'टेक श्रेणियाँ (मास्टर उपकरण श्रेणियों से लिंक)',
      'Customer ↔ Office Thread': 'ग्राहक ↔ ऑफिस संवाद',
      'Technician ↔ Office Thread': 'टेक्नीशियन ↔ ऑफिस संवाद',
      'Hidden from Customer': 'ग्राहक से छुपा हुआ',
      'In-Progress': 'कार्य प्रगति पर',
      'Verify 6-Digit OTP & Mark Completed': '6-अंकीय OTP सत्यापित कर पूर्ण करें',
      'All Vadodara': 'पूरा वडोदरा',
      'My Location': 'मेरी लोकेशन'
    },
    gu: {
      "Dashboard": "ડેશબોર્ડ",
      "Customer 360 Directory": "કસ્ટમર 360 યાદી",
      "Add Customer 360 Profile": "કસ્ટમર 360 પ્રોફાઇલ ઉમેરો",
      "No customers yet. Add your first customer to open their Customer 360 profile.": "હજુ કોઈ ગ્રાહક નથી. કસ્ટમર 360 પ્રોફાઇલ ખોલવા માટે પ્રથમ ગ્રાહક ઉમેરો.",
      "Jobs & Tickets": "જોબ અને ટિકિટ",
      "AMC & Installments": "AMC અને હપ્તા",
      "Stock & Purchase": "સ્ટોક અને ખરીદી",
      "Billing & GST": "બિલિંગ અને GST",
      "CRM Masters": "CRM માસ્ટર્સ",
      "Service Operations & Live Dispatch": "સેવા કામગીરી અને લાઇવ ડિસ્પેચ",
      "Manage service requests, technician assignments and field visits.": "સેવા વિનંતીઓ, ટેકનિશિયનની ફાળવણી અને ફિલ્ડ મુલાકાતો સંભાળો.",
      "Search customer, mobile, ticket or appliance…": "ગ્રાહક, મોબાઇલ, ટિકિટ અથવા ઉપકરણ શોધો…",
      "Auto Dispatch": "ઓટો ડિસ્પેચ",
      "New Service Ticket": "નવી સર્વિસ ટિકિટ",
      "Total Tickets (Today)": "કુલ ટિકિટ (આજે)",
      "SLA On-Time": "સમયસર SLA",
      "Filter Jobs & Tickets": "જોબ અને ટિકિટ ફિલ્ટર કરો",
      "Search tickets": "ટિકિટ શોધો",
      "Ticket, customer, area…": "ટિકિટ, ગ્રાહક, વિસ્તાર…",
      "Date Range": "તારીખની શ્રેણી",
      "All dates": "બધી તારીખો",
      "Last 7 days": "છેલ્લા 7 દિવસ",
      "Custom range": "તારીખો પસંદ કરો",
      "From": "થી",
      "To": "સુધી",
      "Area / City": "વિસ્તાર / શહેર",
      "All areas": "બધા વિસ્તારો",
      "Apply Filters": "ફિલ્ટર લાગુ કરો",
      "No matching tickets": "કોઈ ટિકિટ મળી નથી",
      "Live Technicians": "લાઇવ ટેકનિશિયન",
      "No active technicians": "કોઈ સક્રિય ટેકનિશિયન નથી",
      "Live Dispatch – Route View": "લાઇવ ડિસ્પેચ – રૂટ જુઓ",
      "Service Schedule": "સેવા શેડ્યૂલ",
      "Schedule date": "નિર્ધારિત તારીખ",
      "Schedule Time": "નિર્ધારિત સમય",
      "No visits scheduled for this date.": "આ તારીખે કોઈ મુલાકાત નક્કી નથી.",
      "Dispatch Queue": "ડિસ્પેચ કતાર",
      "No unassigned tickets.": "ફાળવણી વગરની કોઈ ટિકિટ નથી.",
      "Manage ticket status & OTP": "ટિકિટની સ્થિતિ અને OTP સંભાળો",
      "Suggested by service area, online status and active workload. Confirm to save the assignment.": "સૂચન સેવા વિસ્તાર, ઑનલાઇન સ્થિતિ અને વર્તમાન કામ પર આધારિત છે. ફાળવણી સાચવવા પુષ્ટિ કરો.",
      "Select a technician": "ટેકનિશિયન પસંદ કરો",
      "Customers & CRM": "ગ્રાહકો અને CRM",
      "Customer 360": "ગ્રાહક 360",
      "Add Job / Ticket": "જોબ / ટિકિટ ઉમેરો",
      "Add Customer": "ગ્રાહક ઉમેરો",
      "New Ticket": "નવી ટિકિટ",
      "New Job": "નવી જોબ",
      "New Invoice": "નવું બિલ",
      "View Stock": "સ્ટોક જુઓ",
      "Total Purchases": "કુલ ખરીદી",
      "Parts Consumed": "વપરાયેલા ભાગો",
      "Sales After Parts": "ભાગોની કિંમત બાદ વેચાણ",
      "Invoiced Sales": "બિલ કરેલું વેચાણ",
      "From issued invoices": "જારી કરેલા બિલમાંથી",
      "After Parts": "ભાગોની કિંમત બાદ",
      "Units": "ઉપકરણો",
      "Unit": "ઉપકરણ",
      "Bill": "બિલ",
      "Part": "ભાગ",
      "Job": "જોબ",
      "Bills": "બિલ",
      "Cost": "કિંમત",
      "Parts": "ભાગો",
      "Jobs": "જોબ્સ",
      "Paid": "ચૂકવેલ",
      "Unpaid": "બાકી",
      "No installment plan": "કોઈ હપ્તા યોજના નથી",
      "Profile, contact details and credit": "પ્રોફાઇલ, સંપર્ક અને ક્રેડિટ",
      "Active Customer": "સક્રિય ગ્રાહક",
      "Inactive Customer": "નિષ્ક્રિય ગ્રાહક",
      "Credit Limit": "ક્રેડિટ મર્યાદા",
      "Loyalty": "લોયલ્ટી",
      "Pts": "પોઇન્ટ્સ",
      "Category": "શ્રેણી",
      "Brand / OEM": "બ્રાન્ડ / OEM",
      "City / Area": "શહેર / વિસ્તાર",
      "Email": "ઇમેઇલ",
      "Contact Person": "સંપર્ક વ્યક્તિ",
      "Transport": "પરિવહન",
      "Consignee": "માલ મેળવનાર",
      "Call": "કૉલ",
      "WhatsApp": "વૉટ્સઍપ",
      "More": "વધુ",
      "Registered Appliances & Warranty": "નોંધાયેલા ઉપકરણો અને વોરંટી",
      "Appliance records and coverage": "ઉપકરણોની વિગતો અને વોરંટી",
      "Warranty Active": "વોરંટી ચાલુ",
      "Warranty Expired": "વોરંટી પૂરી થઈ",
      "Purchase": "ખરીદી",
      "Until": "સુધી",
      "No appliances registered yet.": "હજુ કોઈ ઉપકરણ નોંધાયેલ નથી.",
      "Service Jobs & Tickets": "સર્વિસ જોબ્સ અને ટિકિટો",
      "Service history and completion verification": "સર્વિસ ઇતિહાસ અને પૂર્ણતાની ચકાસણી",
      "No service jobs yet.": "હજુ કોઈ સર્વિસ જોબ નથી.",
      "New": "નવું",
      "Assigned": "સોંપેલ",
      "Completed": "પૂર્ણ",
      "In Progress": "કામ ચાલુ છે",
      "OTP Pending": "OTP બાકી",
      "Cancelled": "રદ",
      "GST Billing & Invoices": "GST બિલિંગ અને બિલ",
      "Invoices, tax and payment status": "બિલ, કર અને ચુકવણીની સ્થિતિ",
      "Invoice No.": "બિલ નંબર",
      "Date": "તારીખ",
      "Amount": "રકમ",
      "Status": "સ્થિતિ",
      "No invoices issued yet.": "હજુ કોઈ બિલ જારી થયું નથી.",
      "Spare Parts Used": "વપરાયેલા સ્પેર પાર્ટ્સ",
      "Approved parts used for this customer": "આ ગ્રાહક માટે મંજૂર કરેલા ભાગો",
      "Part / Item": "ભાગ / વસ્તુ",
      "Qty Used": "વપરાયેલ જથ્થો",
      "Parts Amount": "ભાગોની રકમ",
      "No approved parts usage.": "ભાગોના વપરાશની કોઈ મંજૂર નોંધ નથી.",
      "AMC & EMI Status": "AMC અને EMI સ્થિતિ",
      "Service contracts and installment plans": "સર્વિસ કરાર અને હપ્તા યોજનાઓ",
      "Expired": "સમાપ્ત",
      "EMI Plan": "EMI યોજના",
      "No AMC recorded.": "કોઈ AMC નોંધાયેલ નથી.",
      "Performance / Profit": "પ્રદર્શન / નફો",
      "Monthly Sales (before GST)": "માસિક વેચાણ (GST પહેલાં)",
      "No billed sales history.": "બિલ કરેલા વેચાણનો ઇતિહાસ નથી.",
      "Service Verification (6-Digit OTP)": "સર્વિસ ચકાસણી (6 અંકનો OTP)",
      "No OTP awaiting verification.": "ચકાસણી માટે કોઈ OTP બાકી નથી.",
      "Ticket": "ટિકિટ",
      "6-Digit OTP": "6 અંકનો OTP",
      "Send OTP": "OTP મોકલો",
      "Send OTP via WhatsApp": "વૉટ્સઍપથી OTP મોકલો",
      "Verify OTP": "OTP ચકાસો",
      "OTP could not be verified. Check the code and try again.": "OTP ચકાસી શકાયો નહીં. કોડ ચકાસો અને ફરી પ્રયાસ કરો.",
      "Loading customer profile…": "ગ્રાહક પ્રોફાઇલ લોડ થઈ રહી છે…",
      "Could not load this customer profile.": "આ ગ્રાહક પ્રોફાઇલ લોડ થઈ શકી નહીં.",
      'Overview': 'ઓવરવ્યૂ',
      'Features': 'ફીચર્સ',
      'Pricing & Plans': 'પ્લાન અને કિંમત',
      'Online Store & RO': 'ઓનલાઇન સ્ટોર અને RO',
      'Doorstep Service': 'ડોરસ્ટેપ સર્વિસ',
      'Workspace guide': 'વર્કસ્પેસ ગાઇડ',
      'Contact': 'સંપર્ક કરો',
      'Product & Store': 'પ્રોડક્ટ અને સ્ટોર',
      'Workspaces': 'વર્કસ્પેસ',
      'Customer Portal': 'કસ્ટમર પોર્ટલ',
      'Technician App': 'ટેકનિશિયન એપ',
      'CRM / Billing / Admin': 'CRM / બિલિંગ / એડમિન',
      'Request a free trial': 'ફ્રી ટ્રાયલ શરૂ કરો',
      'Become a reseller': 'રીસેલર બનો',
      'Sign in': 'સાઇન ઇન',
      'Sign out': 'લોગ આઉટ',
      'Logout': 'લોગ આઉટ',
      'Store': 'સ્ટોર',
      'Workspace': 'વર્કસ્પેસ',
      'Online Store & Service': 'ઓનલાઇન સ્ટોર અને સર્વિસ',
      'Free Trial & Reseller': 'ફ્રી ટ્રાયલ અને રીસેલર',
      'From the counter': 'કાઉન્ટરથી લઈને',
      'to the field.': 'ફિલ્ડ સુધી.',
      'Water service & ERP software': 'વોટર સર્વિસ અને ERP સોફ્ટવેર',
      'Tools for your team': 'તમારી ટીમ માટેના ટૂલ્સ',
      'Billing, Purchase & Accounts': 'બિલિંગ, પરચેઝ અને એકાઉન્ટ્સ',
      'CRM, OTP & Maintenance': 'CRM, OTP અને મેઇન્ટેનન્સ',
      'Contact the team': 'ટીમનો સંપર્ક કરો',
      'Request a walkthrough': 'ડેમો બુક કરો',
      'Customer Self-Service': 'કસ્ટમર સેલ્ફ-સર્વિસ',
      'Field Operations': 'ફિલ્ડ ઓપરેશન્સ',
      'Private Earnings': 'ખાનગી કમાણી',
      'Platform Owner (Private)': 'પ્લેટફોર્મ ઓનર (ખાનગી)',
      'Companies, Plans & Resellers': 'કંપનીઓ, પ્લાન અને રીસેલર',
      'CRM & Service': 'CRM અને સર્વિસ',
      'Customer 360, Appliances & Tickets': 'કસ્ટમર 360, ઉપકરણો અને ટિકિટ',
      'Leads, Form Builders & Projects': 'લીડ્સ, ફોર્મ બિલ્ડર અને પ્રોજેક્ટ્સ',
      'Technicians & Party Allocation': 'ટેકનિશિયન અને પાર્ટી ફાળવણી',
      'AMC, PM & Rental Billing': 'AMC, PM અને રેન્ટલ બિલિંગ',
      'ERP, Purchase & Accounts': 'ERP, પરચેઝ અને એકાઉન્ટ્સ',
      'Purchase, PO, GRN & Suppliers': 'પરચેઝ, PO, GRN અને સપ્લાયર્સ',
      'Inventory, Approvals, BOM & Barcode': 'ઇન્વેન્ટરી, મંજૂરી, BOM અને બારકોડ',
      'GST Sales, Split Pay & Print': 'GST સેલ્સ, સ્પ્લિટ પે અને પ્રિન્ટ',
      'Accounts, P&L, Ledger & GSTR': 'એકાઉન્ટ્સ, P&L, લેજર અને GSTR',
      'HR, Store & Admin': 'HR, સ્ટોર અને એડમિન',
      'HR, Payroll, Leaves & Form 16': 'HR, પેરોલ, રજાઓ અને ફોર્મ 16',
      'Web Orders, Loyalty & Settings': 'વેબ ઓર્ડર, લોયલ્ટી અને સેટિંગ્સ',
      'Users & Integrity Snapshot': 'યુઝર્સ અને સિસ્ટમ સ્નેપશોટ',
      'Assigned Complaints & Parts': 'ફાળવેલ ફરિયાદો અને પાર્ટ્સ',
      'Duty, GPS & Travel Claims': 'ડ્યુટી, GPS અને મુસાફરી ખર્ચ',
      'My Commission & History': 'મારું કમિશન અને હિસ્ટ્રી',
      'My Invoices': 'મારા બિલ',
      'Open Complaints': 'ખુલ્લી ફરિયાદો',
      'Customers (360)': 'કસ્ટમર (360)',
      'Active AMCs': 'સક્રિય AMC',
      'Collected Revenue': 'મળેલ આવક',
      'Plan Validity': 'પ્લાન અવધિ',
      'Active Visits': 'સક્રિય વિઝિટ',
      'Total Assigned': 'કુલ ફાળવેલ',
      'Available Parts': 'ઉપલબ્ધ પાર્ટ્સ',
      'My Appliances': 'મારા ઉપકરણો',
      'My Commission Rate': 'મારો કમિશન દર',
      'My Commission Wallet': 'મારું કમિશન વોલેટ',
      'Service & Revenue Overview': 'સર્વિસ અને આવક ઓવરવ્યૂ',
      'Ticket & SLA Progress': 'ટિકિટ અને SLA પ્રગતિ',
      'Upcoming Schedules': 'આગામી શેડ્યૂલ',
      'Add Customer 360 Profile (5-Tab Master)': 'નવું કસ્ટમર 360 પ્રોફાઇલ ઉમેરો',
      'Register Customer Appliance & Create Complaint': 'કસ્ટમરનું ઉપકરણ ઉમેરો અને ફરિયાદ બનાવો',
      'Complaints & 6-Digit OTP Lifecycle': 'ફરિયાદો અને 6-અંકનો OTP',
      'My Assigned Complaints (Active & Multi-Job Queue)': 'મારી ફાળવેલ ફરિયાદો',
      'Customer 360 Directory (Click to Inspect Appliances, Bills & Points)': 'કસ્ટમર 360 ડિરેક્ટરી (ઉપકરણ, બિલ અને પોઈન્ટ્સ જુઓ)',
      'Dynamic Lead & Ticket Form Builder': 'ડાયનેમિક લીડ અને ટિકિટ ફોર્મ બિલ્ડર',
      'Save Customer 360': 'કસ્ટમર 360 સાચવો',
      'Register Appliance': 'ઉપકરણ રજિસ્ટર કરો',
      'Create Ticket': 'ટિકિટ બનાવો',
      'Submit Ticket': 'ટિકિટ સબમિટ કરો',
      'Open Customer 360': 'કસ્ટમર 360 ખોલો',
      'Save Technician': 'ટેકનિશિયન સાચવો',
      'Add Custom Field': 'કસ્ટમ ફીલ્ડ ઉમેરો',
      'Target Form': 'ટાર્ગેટ ફોર્મ',
      'Field Label *': 'ફીલ્ડનું નામ *',
      'Field Type': 'ફીલ્ડ પ્રકાર',
      'Customer *': 'કસ્ટમર પસંદ કરો *',
      'Assign Technician': 'ટેકનિશિયન પસંદ કરો',
      'Assigned Complaint *': 'ફાળવેલ ફરિયાદ પસંદ કરો *',
      'Spare Part Used *': 'વપરાયેલ સ્પેર પાર્ટ *',
      'Quantity': 'જથ્થો',
      'Amount Taken (₹)': 'લીધેલ રકમ (₹)',
      'Customer Payment Mode': 'ચુકવણીની રીત',
      'Submit Parts for Office Approval': 'ઓફિસ મંજૂરી માટે પાર્ટ્સ મોકલો',
      'Update': 'અપડેટ કરો',
      'Customer 360 Dossier': 'કસ્ટમર 360 ડોઝિયર',
      'Dark': 'ડાર્ક',
      'Light': 'લાઇટ',
      'AD Universe Access': 'AD યુનિવર્સ લોગિન',
      'Select your division portal to continue': 'આગળ વધવા માટે તમારું પોર્ટલ પસંદ કરો',
      'Shopping Bag': 'શોપિંગ બેગ',
      'Place Online Order': 'ઓનલાઇન ઓર્ડર કરો',
      'Filter menu...': 'મેનુ શોધો...',
      'Search customers, tickets, modules...': 'કસ્ટમર, ટિકિટ, મોડ્યુલ શોધો...',
      'Search options...': 'વિકલ્પો શોધો...',
      'No matching options': 'કોઈ વિકલ્પ મળ્યો નથી',
      'Select Customer...': 'કસ્ટમર શોધો અથવા પસંદ કરો...',
      'Overview & Credit': 'ઓવરવ્યૂ અને ક્રેડિટ',
      'Appliances': 'ઉપકરણો',
      'Complaints': 'ફરિયાદો',
      'Invoices & AMC': 'બિલ અને AMC',
      'Loyalty & Actions': 'લોયલ્ટી અને એક્શન',
      'Dashboard Overview': 'ડેશબોર્ડ ઓવરવ્યૂ',
      'Locations, SMTP, SMS & Webhooks': 'લોકેશન, SMTP, SMS અને વેબહુક',
      'Subscriptions, Support & Custom': 'સબ્સ્ક્રિપ્શન, સપોર્ટ અને કસ્ટમ',
      'Quick Workspace Launch': 'ઝડપી વર્કસ્પેસ લોન્ચ',
      'Quick Actions': 'ઝડપી એક્શન',
      'Customer 360 & Tickets': 'કસ્ટમર 360 અને ટિકિટ',
      'Inventory & Approvals': 'ઇન્વેન્ટરી અને મંજૂરી',
      'GST Billing & Print': 'GST બિલિંગ અને પ્રિન્ટ',
      'Locations Master (Country, State & City)': 'લોકેશન માસ્ટર (દેશ, રાજ્ય અને શહેર)',
      'Save State / City': 'રાજ્ય / શહેર સાચવો',
      'Email SMTP, SMS API & WhatsApp Cloud API': 'ઈમેલ SMTP, SMS API અને વોટ્સએપ API',
      'Save Messaging Config': 'મેસેજિંગ સેટિંગ સાચવો',
      'Connect CRM Leads (Google Ads & Facebook Lead Webhooks)': 'CRM લીડ વેબહુક (Google Ads અને Facebook)',
      'Connect Webhook': 'વેબહુક કનેક્ટ કરો',
      'Test Google Lead Capture': 'Google લીડ ટેસ્ટ કરો',
      'Total Calls': 'કુલ કોલ્સ',
      'CRM & Service Masters': 'CRM અને સર્વિસ માસ્ટર્સ',
      'Bulk Import Masters CSV': 'બલ્ક CSV માસ્ટર ઇમ્પોર્ટ',
      'Due Installments': 'બાકી હપ્તા (EMI)',
      'Monthly PM & Service Calendar': 'માસિક PM અને સર્વિસ કેલેન્ડર',
      'Issue / Return Stock to Employee': 'કર્મચારીને સ્ટોક આપો / પરત લો',
      'User Permissions Matrix': 'યુઝર પરમિશન મેટ્રિક્સ',
      'Open Full Graphical 360 View': 'ગ્રાફિકલ કસ્ટમર 360 ખોલો',
      'Test Facebook Lead Capture': 'Facebook લીડ ટેસ્ટ કરો',
      'My Subscriptions & Plan Quotas': 'મારું સબ્સ્ક્રિપ્શન અને પ્લાન ક્વોટા',
      'Print Subscription': 'સબ્સ્ક્રિપ્શન પ્રિન્ટ કરો',
      'Add Support Ticket or Customization Request': 'સપોર્ટ ટિકિટ અથવા કસ્ટમાઇઝેશન ઉમેરો',
      'Submit Ticket / Request': 'ટિકિટ / વિનંતી સબમિટ કરો',
      'Support & Customization Tickets': 'સપોર્ટ અને કસ્ટમાઇઝેશન ટિકિટ',
      'Save Company Master Settings': 'કંપની માસ્ટર સેટિંગ સાચવો',
      'Save Lead': 'લીડ સાચવો',
      'Save Project': 'પ્રોજેક્ટ સાચવો',
      'Save Supplier': 'સપ્લાયર સાચવો',
      'Generate Payroll': 'પેરોલ જનરેટ કરો',
      'Run Integrity Snapshot': 'સિસ્ટમ સ્નેપશોટ ચલાવો',
      'Create Account': 'એકાઉન્ટ બનાવો',
      'Allocate Rental Plant': 'રેન્ટલ પ્લાન્ટ ફાળવો',
      'Approve': 'મંજૂર કરો',
      'Reject': 'નામંજૂર કરો',
      'Copy': 'કોપી કરો',
      'Print': 'પ્રિન્ટ કરો',
      'Send': 'મોકલો',
      'Search customers by Name, Mobile, Code or Area...': 'નામ, મોબાઇલ, કોડ અથવા વિસ્તારથી કસ્ટમર શોધો...',
      'All Modules': 'બધા મોડ્યુલ',
      'CRM & Field': 'CRM અને ફિલ્ડ',
      'Billing & Purchase': 'બિલિંગ અને પરચેઝ',
      'Accounts & GST': 'એકાઉન્ટ્સ અને GST',
      'HR & Payroll': 'HR અને પેરોલ',
      'Webshop & SaaS': 'વેબશોપ અને SaaS',
      'Start Free Trial': 'ફ્રી ટ્રાયલ શરૂ કરો',
      'Book Doorstep Service': 'ડોરસ્ટેપ સર્વિસ બુક કરો',
      'Open Online Store': 'ઓનલાઇન સ્ટોર ખોલો',
      'All Details': 'તમામ વિગતો',
      'About Website & Platform Details': 'વેબસાઇટ અને પ્લેટફોર્મની સંપૂર્ણ વિગતો',
      'F & Q': 'પ્રશ્નો અને જવાબો',
      'Why Choose Us & Frequently Asked Questions': 'અમને કેમ પસંદ કરો અને સામાન્ય પ્રશ્નો',
      'Founder & Leadership — AD Universe': 'સ્થાપક અને નેતૃત્વ — AD યુનિવર્સ',
      'Google Reviews': 'ગૂગલ રિવ્યુઝ',
      'Trusted by Service & Enterprise Teams': 'સર્વિસ અને એન્ટરપ્રાઇઝ ટીમોનો વિશ્વાસ',
      'Sign In / Service Portal': 'સાઇન ઇન / સર્વિસ પોર્ટલ',
      'Active': 'સક્રિય',
      'Coming Soon': 'ટૂંક સમયમાં',
      'AD Sales & Service Hub': 'AD સેલ્સ એન્ડ સર્વિસ હબ',
      'Open Map & Directions': 'મેપ અને દિશાઓ ખોલો',
      'Service & AMC': 'સર્વિસ અને AMC',
      'Service Calendar & Bulk Assign': 'સર્વિસ કેલેન્ડર અને બલ્ક ફાળવણી',
      'Create AMC Contract': 'નવો AMC કરાર બનાવો',
      'PM Service Schedules': 'PM સર્વિસ શેડ્યૂલ',
      'AMC Installments': 'AMC હપ્તા',
      'Rental Plant Billing': 'રેન્ટલ પ્લાન્ટ બિલિંગ',
      'Service & AMC Reminders': 'સર્વિસ અને AMC રિમાઇન્ડર',
      'SMS / WhatsApp Templates': 'SMS / વૉટ્સઍપ ટેમ્પલેટ',
      'Sent Messages Log': 'મોકલેલા સંદેશાઓનો લોગ',
      'Master': 'માસ્ટર',
      'Countries & States (World)': 'દેશો અને રાજ્યો (વિશ્વ)',
      'Cities, Areas & Pincodes': 'શહેરો, વિસ્તારો અને પિનકોડ',
      'Brands & Categories': 'બ્રાન્ડ અને શ્રેણીઓ',
      'AMC Plans (Features & Desc)': 'AMC પ્લાન (ફીચર્સ અને વર્ણન)',
      'Products & Spares Warranty': 'પ્રોડક્ટ અને સ્પેર્સ વોરંટી',
      'OEM / Manufacturers': 'OEM / ઉત્પાદકો',
      'HSN & Tax Codes': 'HSN અને ટેક્સ કોડ',
      'Complaint Issues': 'ફરિયાદના કારણો',
      'Complaint / Lead Sources': 'ફરિયાદ / લીડ સ્ત્રોત',
      'Payment Modes': 'ચુકવણીની રીતો',
      'Expense Types': 'ખર્ચના પ્રકારો',
      'Terms & Job Policies': 'નિયમો અને જોબ નીતિઓ',
      'All CRM Masters Table': 'બધા CRM માસ્ટર ટેબલ',
      'Bulk CSV Import': 'બલ્ક CSV ઇમ્પોર્ટ',
      'Leads & Form Builder': 'લીડ અને ફોર્મ બિલ્ડર',
      'Technicians & HR': 'ટેકનિશિયન અને HR',
      'Purchase, Inventory & Mfg': 'ખરીદી, ઇન્વેન્ટરી અને ઉત્પાદન',
      'Manufacturing & Custom BOM': 'મેન્યુફેક્ચરિંગ અને કસ્ટમ BOM',
      'Production Orders & Checklist': 'પ્રોડક્શન ઓર્ડર અને ચેકલિસ્ટ',
      'Production Orders & Visual Guide': 'પ્રોડક્શન ઓર્ડર અને વિઝ્યુઅલ ગાઇડ',
      'Manufacturing BOM & Custom Order': 'મેન્યુફેક્ચરિંગ BOM અને કસ્ટમ ઓર્ડર',
      'Manufacturing BOM & Custom Customer Machine Order': 'મેન્યુફેક્ચરિંગ BOM અને કસ્ટમ મશીન ઓર્ડર',
      'Manufacturing Orders, Visual Assembly Guide & Stock Posting': 'પ્રોડક્શન ઓર્ડર, વિઝ્યુઅલ અસેમ્બલી ગાઇડ અને સ્ટોક પોસ્ટિંગ',
      'Select Finished Product (Inventory SKU or New Custom)': 'તૈયાર પ્રોડક્ટ પસંદ કરો (સ્ટોક SKU અથવા કસ્ટમ)',
      '+ Assemble New Custom Product SKU': '+ નવું કસ્ટમ પ્રોડક્ટ SKU અસેમ્બલ કરો',
      'Finished / Custom Product Name *': 'તૈયાર / કસ્ટમ પ્રોડક્ટનું નામ *',
      'For Customer (Optional)': 'ગ્રાહક માટે (વૈકલ્પિક)',
      'In-House Stock Assembly (No Customer)': 'ઇન-હાઉસ સ્ટોક અસેમ્બલી (ગ્રાહક વગર)',
      'Production Qty *': 'ઉત્પાદન જથ્થો *',
      'Raw Materials / Spare Parts BOM (Auto Stock Cost & Visual Assembly Guide)': 'કાચો માલ / સ્પેર પાર્ટ્સ BOM (ઓટો કિંમત અને વિઝ્યુઅલ ગાઇડ)',
      'Add Component Row': 'પાર્ટ ઉમેરો',
      'Select Spare Part from Stock...': 'સ્ટોકમાંથી સ્પેર પાર્ટ પસંદ કરો...',
      'Labour Charges (₹)': 'મજૂરી ખર્ચ (₹)',
      'Additional Charges / Packaging (₹)': 'વધારાનો ખર્ચ / પેકેજિંગ (₹)',
      'Finished Selling Price / Unit (₹)': 'તૈયાર વેચાણ કિંમત / યુનિટ (₹)',
      'Allocate Assembly to Staff / Technician': 'અસેમ્બલી સ્ટાફ / ટેકનિશિયનને સોંપો',
      'Assign Later / Workshop': 'પછી સોંપો / વર્કશોપ',
      'Raw Components:': 'કાચો માલ:',
      'Labour + Extra:': 'મજૂરી + વધારાનો:',
      'Total Manufacturing Cost:': 'કુલ ઉત્પાદન ખર્ચ:',
      'Per-Unit Cost:': 'પ્રતિ યુનિટ ખર્ચ:',
      'Create Manufacturing Order': 'મેન્યુફેક્ચરિંગ ઓર્ડર બનાવો',
      'Visual Parts': 'વિઝ્યુઅલ પાર્ટ્સ',
      'Complete & Stock': 'પૂર્ણ કરો અને સ્ટોક ઉમેરો',
      'Stock Posted': 'સ્ટોક ઉમેરાયો',
      'Visual Assembly Guide & Raw Parts Checklist': 'વિઝ્યુઅલ અસેમ્બલી ગાઇડ અને રો પાર્ટ્સ ચેકલિસ્ટ',
      'Billing & Accounts': 'બિલિંગ અને એકાઉન્ટ્સ',
      'Create GST Invoice / Quote': 'GST બિલ / ક્વોટેશન બનાવો',
      'Invoices, Held Bills & Print': 'બિલ, હોલ્ડ બિલ અને પ્રિન્ટ',
      'GSTR & P&L Summary': 'GSTR અને નફો-નુકસાન સારાંશ',
      'Post Journal / Expense': 'જર્નલ / ખર્ચ નોંધો',
      'Day Book & Bank Reconcile': 'ડે બુક અને બેંક મિલાન',
      'Store, Settings & Admin': 'સ્ટોર, સેટિંગ્સ અને એડમિન',
      'Staff & Seat Quotas': 'સ્ટાફ અને સીટ ક્વોટા',
      'Customers': 'ગ્રાહકો',
      'Customer List': 'ગ્રાહક યાદી',
      'Add Customer': 'ગ્રાહક ઉમેરો',
      'Edit Customer': 'ગ્રાહક સુધારો',
      'ID / Password': 'ID / પાસવર્ડ',
      'Register Appliance': 'ઉપકરણ નોંધાવો',
      'Appliances List': 'ઉપકરણોની યાદી',
      'Bulk Import / Export': 'બલ્ક ઇમ્પોર્ટ / એક્સપોર્ટ',
      'Analytics & SLA': 'એનાલિટિક્સ અને SLA',
      'Executive Analytics & SLA Overview': 'એક્ઝિક્યુટિવ એનાલિટિક્સ અને SLA ઓવરવ્યૂ',
      'Open Drill-Down Report': 'વિગતવાર રિપોર્ટ ખોલો',
      'Analytical': 'વિશ્લેષણાત્મક',
      'Detailed': 'વિગતવાર',
      'Total Calls': 'કુલ કોલ્સ',
      'Open / Active': 'ખુલ્લા / સક્રિય',
      'New Complaints': 'નવી ફરિયાદો',
      'Pending Services': 'બાકી સર્વિસિસ',
      'Assigned Calls': 'સોંપેલા કોલ્સ',
      'Pending / New Calls': 'બાકી / નવા કોલ્સ',
      'Calls Closed': 'બંધ થયેલ કોલ્સ',
      'Breakdown Calls': 'બ્રેકડાઉન કોલ્સ',
      'PM Service Calls': 'PM સર્વિસ કોલ્સ',
      'Registered Appliances': 'નોંધાયેલા ઉપકરણો',
      'Total Customers': 'કુલ ગ્રાહકો',
      'Active Accounts': 'સક્રિય ખાતાઓ',
      'Service Requests': 'સેવા વિનંતીઓ',
      'Month-Wise Service & Revenue Trend': 'માસિક સર્વિસ અને આવક ટ્રેન્ડ',
      'Service Calls': 'સર્વિસ કોલ્સ',
      'Revenue (₹)': 'આવક (₹)',
      'Customer & SLA Rings': 'ગ્રાહક અને SLA રિંગ્સ',
      'Total SLA': 'કુલ SLA',
      'Live SLA & Operations Health': 'લાઇવ SLA અને કામગીરી સ્થિતિ',
      'Live': 'લાઇવ',
      'Resolution Completion Rate': 'સમાધાન પૂર્ણતા દર',
      'Active Technicians': 'સક્રિય ટેકનિશિયન',
      'Stock Inventory Value': 'સ્ટોક ઇન્વેન્ટરી મૂલ્ય',
      'Inspect Detailed Filter Report': 'વિગતવાર ફિલ્ટર રિપોર્ટ જુઓ',
      'Calls by Service Area': 'સર્વિસ વિસ્તાર મુજબ કોલ્સ',
      'Calls by Product / Category': 'પ્રોડક્ટ / શ્રેણી મુજબ કોલ્સ',
      'Filter List': 'યાદી ફિલ્ટર કરો',
      'Analytics & Service Detail Breakdown': 'એનાલિટિક્સ અને સર્વિસ વિગત',
      'Un-Resolved Calls · Last 3 Days': 'બાકી કોલ્સ · છેલ્લા 3 દિવસ',
      'Un-Resolved Calls · Last 6 Days': 'બાકી કોલ્સ · છેલ્લા 6 દિવસ',
      'Un-Resolved Calls · Last 12 Days': 'બાકી કોલ્સ · છેલ્લા 12 દિવસ',
      'Un-Resolved Calls · 12+ Days': 'બાકી કોલ્સ · 12+ દિવસ',
      'Water Service & Enterprise ERP': 'વોટર સર્વિસ અને એન્ટરપ્રાઇઝ ERP',
      'Select All Visible': 'દેખાતી બધી પસંદ કરો',
      'Bulk Allocate Technician': 'બલ્ક ટેકનિશિયન ફાળવો',
      'Send Notification to Customer': 'ગ્રાહકને સૂચના મોકલો',
      'Show All Dates': 'બધી તારીખો બતાવો',
      'Clear Date Filter': 'તારીખ ફિલ્ટર દૂર કરો',
      'Prev Month': 'પાછલો મહિનો',
      'Next Month': 'આગળનો મહિનો',
      'AMC Service': 'AMC સર્વિસ',
      'Warranty Routine Service': 'વોરંટી રૂટિન સર્વિસ',
      'Allocated': 'ફાળવેલ',
      'Notified': 'જાણ કરેલ',
      'Due Today': 'આજે બાકી',
      'Scheduled': 'નિર્ધારિત',
      'In Production': 'ઉત્પાદનમાં',
      'Workshop': 'વર્કશોપ',
      'All Service Plans (AMC + Warranty)': 'બધા સર્વિસ પ્લાન (AMC + વોરંટી)',
      'All Appliance Categories': 'બધી ઉપકરણ શ્રેણીઓ',
      'All Areas': 'બધા વિસ્તારો',
      'All Appliances': 'બધા ઉપકરણો',
      'Mobile App + Email': 'મોબાઇલ એપ + ઇમેઇલ',
      'Expand Map': 'મેપ મોટો કરો',
      'Live Google Map — Route & Complaints': 'લાઇવ ગૂગલ મેપ — રૂટ અને ફરિયાદો',
      'All Complaints, Search & 6-Digit OTP Verification': 'બધી ફરિયાદો, શોધ અને 6-અંકનો OTP',
      'Create New Service Ticket': 'નવી સર્વિસ ટિકિટ બનાવો',
      'Filter menu': 'મેનુ શોધો',
      'Search': 'શોધો',
      'Reset': 'રીસેટ',
      'View': 'જુઓ',
      'Edit': 'ફેરફાર',
      'Save': 'સાચવો',
      'All': 'બધા',
      'Online': 'ઓનલાઇન',
      'Offline': 'ઓફલાઇન',
      'Unassigned': 'ફાળવેલ નથી',
      'Today': 'આજે',
      'Closed': 'બંધ',
      'Sun': 'રવિ', 'Mon': 'સોમ', 'Tue': 'મંગળ', 'Wed': 'બુધ', 'Thu': 'ગુરુ', 'Fri': 'શુક્ર', 'Sat': 'શનિ',
      'January': 'જાન્યુઆરી', 'February': 'ફેબ્રુઆરી', 'March': 'માર્ચ', 'April': 'એપ્રિલ', 'May': 'મે', 'June': 'જૂન',
      'July': 'જુલાઈ', 'August': 'ઓગસ્ટ', 'September': 'સપ્ટેમ્બર', 'October': 'ઓક્ટોબર', 'November': 'નવેમ્બર', 'December': 'ડિસેમ્બર',
      'Completed Today': 'આજે પૂર્ણ',
      'Complaint Dossier & Remarks': 'ફરિયાદ વિગત અને નોંધ',
      'Customer View & Step-by-Step Job Flow': 'ગ્રાહક વિગત અને સ્ટેપ-બાય-સ્ટેપ જોબ ફ્લો',
      'Live Complaints & Nearest Technician Dispatch Map': 'લાઇવ ફરિયાદો અને નજીકનો ટેકનિશિયન મેપ',
      'Master Category': 'માસ્ટર શ્રેણી',
      'Short Code / HSN': 'શોર્ટ કોડ / HSN',
      'Master Entry Name': 'માસ્ટર એન્ટ્રી નામ',
      'Add Master Entry': 'માસ્ટર એન્ટ્રી ઉમેરો',
      'Save Product / Spare to Master': 'પ્રોડક્ટ / સ્પેર માસ્ટરમાં સાચવો',
      'Quick Workspace Launch': 'ઝડપી વર્કસ્પેસ લોન્ચ',
      'Live Dispatch Board': 'લાઇવ ડિસ્પેચ બોર્ડ',
      'Inventory & Employee Stock': 'ઇન્વેન્ટરી અને કર્મચારી સ્ટોક',
      'Services Calendar & AMC': 'સર્વિસ કેલેન્ડર અને AMC',
      'Masters & CSV Import': 'માસ્ટર્સ અને CSV ઇમ્પોર્ટ',
      'Jobs & Complaints': 'જોબ્સ અને ફરિયાદો',
      'SLA overdue': 'SLA સમય પાર',
      'OTP: Verified': 'OTP: ચકાસેલ',
      'Due Svc': 'બાકી સર્વિસ',
      'Accepted': 'સ્વીકાર્યું',
      'Completed Jobs': 'પૂર્ણ જોબ્સ',
      'Pending': 'બાકી',
      'Completed Jobs suffix': 'પૂર્ણ જોબ્સ',
      'Pending suffix': 'બાકી',
      'Active suffix': 'સક્રિય',
      'OnlineTotalFmt': '{a} ઓનલાઇન / {b} કુલ',
      'TodayRoutesFmt': 'આજના રૂટ ({a})',
      'MapCaptionFmt': '{a} ફરિયાદો + {b} લાઇવ ટેકનિશિયન પિન • ગૂગલ મેપ મોટો કરો',
      'No routes or complaints in filter.': 'ફિલ્ટરમાં કોઈ રૂટ અથવા ફરિયાદ નથી.',
      'Tip: Click any month bar above to open its live Service & Revenue breakdown.': 'ટિપ: લાઇવ સર્વિસ અને આવક વિગત જોવા માટે ઉપરના કોઈપણ મહિનાના બાર પર ક્લિક કરો.',
      'AD Care': 'AD કેર',
      'AD Universe Customer': 'AD યુનિવર્સ ગ્રાહક',
      'Home Water & Appliance Care': 'હોમ વોટર અને ઉપકરણ સેવા',
      'Pure Water & Effortless Appliance Care': 'શુદ્ધ પાણી અને સરળ ઉપકરણ સંભાળ',
      'Continue to Sign In': 'સાઇન ઇન પર જાઓ',
      'Welcome Back': 'ફરીથી સ્વાગત છે',
      'Sign in with your Mobile Number and Easy Password.': 'તમારા મોબાઇલ નંબર અને સરળ પાસવર્ડથી સાઇન ઇન કરો.',
      'Mobile Number / Customer ID': 'મોબાઇલ નંબર / ગ્રાહક ID',
      'Sign In to AD Care': 'AD કેરમાં સાઇન ઇન કરો',
      'Forgot Password / Reset via OTP?': 'પાસવર્ડ ભૂલી ગયા / OTP થી રીસેટ કરો?',
      'Reset Password via OTP': 'OTP દ્વારા પાસવર્ડ રીસેટ કરો',
      'Send 6-Digit Reset OTP': '6-અંકનો રીસેટ OTP મોકલો',
      'Verify OTP & Update Password': 'OTP ચકાસો અને પાસવર્ડ બદલો',
      'Home Care Overview': 'હોમ કેર ઓવરવ્યૂ',
      'Book Service': 'સર્વિસ બુક કરો',
      'Active AMC Plan': 'સક્રિય AMC પ્લાન',
      'Active Product Warranty': 'સક્રિય પ્રોડક્ટ વોરંટી',
      'Doorstep Appliance Care': 'ડોરસ્ટેપ ઉપકરણ સંભાળ',
      'Open Requests': 'ચાલુ વિનંતીઓ',
      'Due Bills': 'બાકી બિલ',
      'My Registered Appliances': 'મારા નોંધાયેલા ઉપકરણો',
      'Upcoming Service & AMC Mobile Alerts': 'આગામી સર્વિસ અને AMC મોબાઇલ એલર્ટ્સ',
      'Book Complaint': 'ફરિયાદ નોંધાવો',
      'Approved Bills': 'મંજૂર બિલ',
      'Track & Bills': 'ટ્રેક અને બિલ',
      'Pay Bills': 'બિલ ચૂકવો',
      'Profile': 'પ્રોફાઇલ',
      'Pay UPI QR / Razorpay': 'UPI QR / રેઝરપેથી ચૂકવો',
      'Mark All Read': 'બધા વાંચેલા માર્ક કરો',
      'My Saved Addresses & Map Pins': 'મારા સેવ સરનામાં અને મેપ પિન',
      'Language, App & Support': 'ભાષા, એપ અને સપોર્ટ',
      'Install AD Care Mobile App': 'AD કેર મોબાઇલ એપ ઇન્સ્ટોલ કરો',
      'Update Profile': 'પ્રોફાઇલ અપડેટ કરો',
      'Full Name *': 'પૂરું નામ *',
      'Full Name': 'પૂરું નામ',
      'Email Address': 'ઇમેઇલ સરનામું',
      'Saved Addresses & Map Location Pins': 'સેવ કરેલા સરનામાં અને મેપ પિન',
      'Manage Home, Office & Branch locations with GPS map pins.': 'GPS મેપ પિન સાથે ઘર, ઓફિસ અને શાખાના સરનામાં મેનેજ કરો.',
      'Default': 'ડિફોલ્ટ',
      'Book Complaint / Service Request': 'ફરિયાદ / સર્વિસ વિનંતી નોંધાવો',
      'Submit Service Ticket': 'સર્વિસ ટિકિટ સબમિટ કરો',
      'Approved Bills': 'મંજૂર બિલ',
      'Booked': 'બુક થયું',
      'Visit / Repair': 'મુલાકાત / રિપેર',
      'Done': 'પૂર્ણ',
      'Completion OTP:': 'પૂર્ણતા OTP:',
      'Assigned Specialist:': 'નિયુક્ત નિષ્ણાત:',
      'Open UPI App': 'UPI એપ ખોલો',
      'Copy UPI ID': 'UPI ID કોપી કરો',
      'Pay via Razorpay': 'રેઝરપેથી ચૂકવો',
      'Submit Payment Reference': 'ચુકવણી રેફરન્સ સબમિટ કરો',
      'Service': 'સર્વિસ',
      'Home': 'હોમ',
      'Field Duty': 'ફિલ્ડ ડ્યુટી',
      'Field Team': 'ફિલ્ડ ટીમ',
      'Start Duty / Punch In': 'ડ્યુટી શરૂ / પંચ ઇન',
      'Punched In · Active': 'પંચ ઇન · સક્રિય',
      'Punched In · Duty Active': 'પંચ ઇન · ડ્યુટી સક્રિય',
      'Tap Start Duty / Punch In to begin your shift.': 'તમારી શિફ્ટ શરૂ કરવા માટે ડ્યુટી શરૂ / પંચ ઇન દબાવો.',
      'Punch Out': 'પંચ આઉટ',
      'Pending Accept': 'સ્વીકૃતિ બાકી',
      'Active Jobs': 'સક્રિય કામ',
      'Completed Today': 'આજે પૂર્ણ',
      'Assigned Complaints': 'સોંપેલી ફરિયાદો',
      'Select All': 'બધા પસંદ કરો',
      'Bulk Accept': 'બલ્ક સ્વીકારો',
      'Accept Complaint': 'ફરિયાદ સ્વીકારો',
      'Open Customer View & Steps': 'ગ્રાહક વિગત અને સ્ટેપ્સ ખોલો',
      'Navigate': 'નકશો ખોલો',
      'Commission Earnings': 'કમિશન આવક',
      'Today, This Week & This Month total commission breakdown.': 'આજ, આ અઠવાડિયા અને આ મહિનાનું કુલ કમિશન.',
      'Today': 'આજે',
      'This Week': 'આ અઠવાડિયે',
      'This Month': 'આ મહિને',
      'Customer Name': 'ગ્રાહકનું નામ',
      'Commission Amount': 'કમિશન રકમ',
      'My Assigned Spare Parts Stock': 'મારો સોંપેલો સ્પેર પાર્ટ્સ સ્ટોક',
      'Live van/bag spare parts issued to you by Store/Admin.': 'સ્ટોર/એડમિન દ્વારા તમને આપવામાં આવેલા લાઇવ સ્પેર પાર્ટ્સ.',
      'Spare Part Approval Status': 'સ્પેર પાર્ટ મંજૂરી સ્થિતિ',
      'Parts submitted on complaints awaiting or cleared by Office/Admin.': 'ઓફિસ/એડમિનની મંજૂરી માટે મોકલેલા સ્પેર પાર્ટ્સ.',
      'App Language & Theme': 'એપ ભાષા અને થીમ',
      'Install AD Field Mobile App': 'AD ફિલ્ડ મોબાઇલ એપ ઇન્સ્ટોલ કરો',
      'Sign Out of AD Field': 'AD ફિલ્ડમાંથી સાઇન આઉટ કરો',
      'Jobs': 'જોબ્સ',
      'Earnings': 'કમિશન',
      'My Stock': 'મારો સ્ટોક',
      'Left': 'બાકી',
      'Pending Approval:': 'મંજૂરી બાકી:',
      'Issued:': 'આપેલ:',
      'Units': 'યુનિટ',
      'Pending': 'બાકી',
      'Jan': 'જાન્યુ', 'Feb': 'ફેબ્રુ', 'Mar': 'માર્ચ', 'Apr': 'એપ્રિ', 'Jun': 'જૂન', 'Jul': 'જુલા', 'Aug': 'ઓગ', 'Sep': 'સપ્ટે', 'Oct': 'ઓક્ટો', 'Nov': 'નવે', 'Dec': 'ડિસે',
      'Hi,': 'નમસ્તે,',
      'Book Service / Complaint': 'સર્વિસ / ફરિયાદ બુક કરો',
      'Book Service Complaint': 'સર્વિસ ફરિયાદ બુક કરો',
      'RO Purifier': 'RO પ્યુરિફાયર',
      'RO Purifiers': 'RO પ્યુરિફાયર',
      'Water Softener': 'વોટર સોફ્ટનર',
      'Gas / Electric Geyser': 'ગેસ / ઇલેક્ટ્રિક ગીઝર',
      'Electric Geyser': 'ઇલેક્ટ્રિક ગીઝર',
      'Washing Machine': 'વોશિંગ મશીન',
      'Split AC': 'સ્પ્લિટ AC',
      'AC Service': 'AC સર્વિસ',
      'UV + UF Purifier': 'UV + UF પ્યુરિફાયર',
      'Commercial RO Plant': 'કોમર્શિયલ RO પ્લાન્ટ',
      'Microwave Oven': 'માઇક્રોવેવ ઓવન',
      'Refrigerator': 'રેફ્રિજરેટર',
      'General Service': 'સામાન્ય સર્વિસ',
      'RO Leakage': 'RO લીકેજ',
      'Low Water Flow': 'ઓછો પાણીનો પ્રવાહ',
      'Bad Taste / High TDS': 'ખરાબ સ્વાદ / વધુ TDS',
      'Pump / Motor Failure': 'પંપ / મોટર ખરાબ',
      'Not Heating': 'ગરમ થતું નથી',
      'Routine PM Service': 'નિયમિત PM સર્વિસ',
      'New Installation': 'નવું ઇન્સ્ટોલેશન',
      'Phone Call': 'ફોન કોલ',
      'Website': 'વેબસાઇટ',
      'IndiaMart': 'ઇન્ડિયામાર્ટ',
      'Walk-In': 'વોક-ઇન',
      'Reference': 'રેફરન્સ',
      'Cash': 'રોકડ',
      'UPI': 'UPI',
      'Card': 'કાર્ડ',
      'Bank Transfer': 'બેંક ટ્રાન્સફર',
      'Razorpay Link': 'રેઝરપે લિંક',
      'Travel': 'મુસાફરી',
      'Food': 'ભોજન',
      'Spare Part': 'સ્પેર પાર્ટ',
      'Medical': 'મેડિકલ',
      'Other': 'અન્ય',
      'On the Way': 'રસ્તામાં છે',
      'En Route': 'રસ્તામાં છે',
      'Arrived': 'પહોંચી ગયા',
      'In Repair': 'રિપેર ચાલુ છે',
      'Work Completed': 'કામ પૂર્ણ',
      'OTP Verified': 'OTP ચકાસેલ',
      'Verified & Locked': 'ચકાસેલ અને લોક',
      'Verified & Closed': 'ચકાસેલ અને બંધ',
      'Reopen Ticket': 'ટિકિટ ફરી ખોલો',
      'Pending Services': 'બાકી સર્વિસ',
      'Keep Your Purifiers Running Pure': 'તમારા પ્યુરિફાયરને શુદ્ધ અને સુરક્ષિત રાખો',
      'Schedule filter care or request urgent technician support in two taps.': 'બે ટેપમાં ફિલ્ટર સર્વિસ શેડ્યૂલ કરો અથવા તાત્કાલિક ટેકનિશિયન બોલાવો.',
      'Valid until': 'માન્યતા તારીખ',
      'Warranty valid until': 'વોરંટી માન્યતા',
      'Visits': 'મુલાકાતો',
      'Appliances': 'ઉપકરણો',
      'Care Ready': 'સર્વિસ માટે તૈયાર',
      'Primary Home': 'મુખ્ય ઘર',
      'Primary Address': 'મુખ્ય સરનામું',
      'Add New': 'નવું ઉમેરો',
      'Alerts': 'એલર્ટ્સ',
      'You are all caught up. We will remind you before scheduled maintenance visits.': 'બધું અપડેટ છે. નિયમિત સર્વિસ પહેલા અમે તમને યાદ અપાવીશું.',
      'No appliances registered yet': 'હજુ સુધી કોઈ ઉપકરણ નોંધાયેલ નથી',
      'Add your RO purifier or appliance for faster 1-tap service.': 'ઝડપી 1-ટેપ સર્વિસ માટે તમારું RO પ્યુરિફાયર અથવા ઉપકરણ ઉમેરો.',
      '+ Register Appliance': '+ ઉપકરણ નોંધાવો',
      '1. Saved Service Address (with Map Pin) *': '1. સેવ કરેલ સર્વિસ સરનામું (મેપ પિન સાથે) *',
      '2. Registered Appliance (at Selected Address)': '2. નોંધાયેલ ઉપકરણ (પસંદ કરેલ સરનામા પર)',
      '3. Issue / Service Category *': '3. સમસ્યા / સર્વિસ શ્રેણી *',
      'General Service / Select Appliance...': 'સામાન્ય સર્વિસ / ઉપકરણ પસંદ કરો...',
      'Pin synced with selected address': 'પસંદ કરેલ સરનામા સાથે પિન સિંક છે',
      'Edit / Add Address': 'સરનામું બદલો / ઉમેરો',
      'Preferred Date': 'પસંદગીની તારીખ',
      'Preferred Time': 'પસંદગીનો સમય',
      '4. Optional Problem Photo': '4. સમસ્યાનો ફોટો (વૈકલ્પિક)',
      'Additional Notes (Optional)': 'વધારાની નોંધ (વૈકલ્પિક)',
      'Optional note (issue dropdown saved automatically)': 'વૈકલ્પિક નોંધ (સમસ્યા આપોઆપ સેવ થશે)',
      'Choose your Saved Address, Appliance & Issue with optional photo.': 'તમારું સેવ સરનામું, ઉપકરણ અને સમસ્યા પસંદ કરો (ફોટો વૈકલ્પિક).',
      'Register My Appliance': 'મારું ઉપકરણ નોંધાવો',
      'Link product brand, model, warranty date & installation address.': 'પ્રોડક્ટ બ્રાન્ડ, મોડેલ, વોરંટી તારીખ અને સરનામું જોડો.',
      'Installed at Saved Address *': 'ઇન્સ્ટોલેશન સરનામું *',
      'Default Primary Address': 'ડિફોલ્ટ મુખ્ય સરનામું',
      'Pick Catalog Product (Optional)': 'કેટલોગ પ્રોડક્ટ પસંદ કરો (વૈકલ્પિક)',
      'Keep current / Manual Model...': 'મેન્યુઅલ મોડેલ દાખલ કરો...',
      'Brand *': 'બ્રાન્ડ *',
      'Appliance Name / Model *': 'ઉપકરણનું નામ / મોડેલ *',
      'Serial Number': 'સીરિયલ નંબર',
      'Purchase Date': 'ખરીદીની તારીખ',
      'Appliance Photo': 'ઉપકરણનો ફોટો',
      'Register Appliance': 'ઉપકરણ નોંધાવો',
      'Complaints': 'ફરિયાદો',
      'No complaints logged yet.': 'હજુ સુધી કોઈ ફરિયાદ નોંધાઈ નથી.',
      'Book First Service Request': 'પ્રથમ સર્વિસ બુક કરો',
      'Live updates active': 'લાઇવ અપડેટ ચાલુ',
      'Details': 'વિગતો',
      'Compact Table View & OTP List': 'સંક્ષિપ્ત કોષ્ટક અને OTP યાદી',
      'No office-approved final invoices issued yet.': 'હજુ સુધી કોઈ મંજૂર અંતિમ બિલ બન્યું નથી.',
      'Total': 'કુલ',
      'Balance Due': 'બાકી રકમ',
      'Receipt / PDF': 'રસીદ / PDF',
      'Saved Addresses': 'સેવ કરેલા સરનામાં',
      'Pay Approved Bill Online': 'મંજૂર બિલ ઓનલાઇન ચૂકવો',
      'Service Request Details': 'સર્વિસ વિનંતી વિગતો',
      'Step 1: Accept a job to unlock Customer Address, Mobile, Map, Spare Parts, QR & OTP.': 'પગલું 1: ગ્રાહકનું સરનામું, મોબાઇલ, મેપ, સ્પેર પાર્ટ્સ, QR અને OTP અનલોક કરવા જોબ સ્વીકારો.',
      'No active assigned complaints right now.': 'હાલમાં કોઈ સક્રિય સોંપેલી ફરિયાદ નથી.',
      'Accept complaint to view phone, address, navigation, parts & OTP': 'ફોન, સરનામું, નકશો, પાર્ટ્સ અને OTP જોવા ફરિયાદ સ્વીકારો',
      'Verified & closed today — automatically clears from this list tomorrow.': 'આજે ચકાસેલ અને બંધ — આવતીકાલે આ યાદીમાંથી આપોઆપ દૂર થશે.',
      'No complaints completed today yet.': 'આજે હજુ સુધી કોઈ ફરિયાદ પૂર્ણ થઈ નથી.',
      'My Custom Assembly Tasks': 'મારા કસ્ટમ એસેમ્બલી કાર્યો',
      'No commission credited yet.': 'હજુ સુધી કોઈ કમિશન જમા થયું નથી.',
      'No spare parts currently issued to your Technician Stock.': 'તમારા ટેકનિશિયન સ્ટોકમાં હાલમાં કોઈ સ્પેર પાર્ટ નથી.',
      'No spare part submissions yet.': 'હજુ સુધી કોઈ સ્પેર પાર્ટ વિનંતી નથી.',
      'Tech Customer View & 5-Step Flow': 'ટેક ગ્રાહક વિગત અને 5-પગલાં પ્રક્રિયા',
      'Step 1 · Tech Customer View': 'પગલું 1 · ગ્રાહક વિગત',
      'Step 2 · Status Update': 'પગલું 2 · સ્થિતિ અપડેટ',
      'Step 3 · Technician Stock Spare Parts & Service Fee': 'પગલું 3 · ટેકનિશિયન સ્ટોક પાર્ટ્સ અને સર્વિસ ફી',
      'Step 4 · Payment & Dynamic Bill UPI QR': 'પગલું 4 · ચુકવણી અને ડાયનેમિક બિલ UPI QR',
      'Step 5 · 6-Digit OTP Verification & Close': 'પગલું 5 · 6-અંક OTP ચકાસણી અને બંધ',
      'Final Step': 'અંતિમ પગલું',
      'Google Map Navigation': 'ગૂગલ મેપ નેવિગેશન',
      'Save Note': 'નોંધ સાચવો',
      'Select from My Stock *': 'મારા સ્ટોકમાંથી પસંદ કરો *',
      'Select Spare Part from My Stock...': 'મારા સ્ટોકમાંથી સ્પેર પાર્ટ પસંદ કરો...',
      'Qty *': 'જથ્થો *',
      'Add Part & Send for Approval': 'પાર્ટ ઉમેરો અને મંજૂરી માટે મોકલો',
      'No spare parts currently available in your Technician Stock. Ask Store/Admin to issue parts if needed.': 'તમારા ટેકનિશિયન સ્ટોકમાં હાલ પાર્ટ્સ નથી. જરૂર હોય તો સ્ટોર/એડમિન પાસેથી મંગાવો.',
      'Submit Service Fee for Approval': 'સર્વિસ ફી મંજૂરી માટે મોકલો',
      'Generate Razorpay Link': 'રેઝરપે લિંક બનાવો',
      'Mark UPI Paid': 'UPI ચુકવણી નોંધો',
      'Ready to Collect': 'વસૂલાત માટે તૈયાર',
      'Company UPI ID:': 'કંપની UPI ID:',
      'Bill Remark:': 'બિલ રિમાર્ક:',
      'Approved/Pending Parts:': 'મંજૂર/બાકી પાર્ટ્સ:',
      'Service Charge (₹ — sends for Office Approval)': 'સર્વિસ ચાર્જ (₹ — ઓફિસ મંજૂરી માટે)',
      'Total Payable:': 'કુલ ચૂકવવાપાત્ર:',
      'Enter Customer 6-Digit OTP *': 'ગ્રાહકનો 6-અંકનો OTP દાખલ કરો *',
      '6-digit OTP from customer': 'ગ્રાહક પાસેથી મળેલ 6-અંકનો OTP',
      'Verify 6-Digit OTP & Close Job': '6-અંકનો OTP ચકાસો અને જોબ બંધ કરો',
      'Complaint verified & closed today.': 'ફરિયાદ આજે ચકાસીને બંધ કરવામાં આવી છે.',
      'Mobile:': 'મોબાઇલ:',
      'Address:': 'સરનામું:',
      'Appliance:': 'ઉપકરણ:',
      'Issue:': 'સમસ્યા:',
      'Work Note:': 'કામની નોંધ:',
      'Parts Used:': 'વપરાયેલ પાર્ટ્સ:',
      'Uploaded Problem Photo:': 'અપલોડ કરેલ સમસ્યા ફોટો:',
      '6-Digit Customer OTP:': 'ગ્રાહકનો 6-અંકનો OTP:',
      'Technician Internal Remark:': 'ટેકનિશિયન આંતરિક નોંધ:',
      'Timeline & Messages:': 'સમયરેખા અને સંદેશા:',
      'No messages yet.': 'હજુ સુધી કોઈ સંદેશ નથી.',
      'To Customer': 'ગ્રાહકને',
      'Internal Tech Remark': 'આંતરિક ટેક નોંધ',
      'Message Service Team': 'સર્વિસ ટીમને સંદેશ મોકલો',
      'Send Message': 'સંદેશ મોકલો',
      'Send Status Message to Customer': 'ગ્રાહકને સ્થિતિ સંદેશ મોકલો',
      'Send Customer Message': 'ગ્રાહકને સંદેશ મોકલો',
      'Internal Remark for Technician': 'ટેકનિશિયન માટે આંતરિક નોંધ',
      'Save Technician Remark': 'ટેકનિશિયન નોંધ સાચવો',
      'Description:': 'વિગત:',
      'Customer:': 'ગ્રાહક:',
      'Assign Technician': 'ટેકનિશિયન સોંપો',
      'Assign': 'સોંપો',
      'Expand Map ↗': 'મેપ મોટો કરો ↗',
      'Live Google Map — Route & Complaints': 'લાઇવ ગૂગલ મેપ — રૂટ અને ફરિયાદો',
      'Technician (Filtered by Category Specialization)': 'ટેકનિશિયન (શ્રેણી નિપુણતા મુજબ)',
      'Ticket No.': 'ટિકિટ નં.',
      'Customer': 'ગ્રાહક',
      'Area': 'વિસ્તાર',
      'Priority': 'પ્રાથમિકતા',
      'Action': 'કાર્ય',
      'Reset': 'રીસેટ',
      'Update': 'અપડેટ',
      'Msgs': 'સંદેશા',
      'Critical': 'અતિ આવશ્યક',
      'High': 'ઉચ્ચ',
      'Medium': 'મધ્યમ',
      'Low': 'સામાન્ય',
      'Zone': 'વિસ્તાર',
      'MRP': 'MRP',
      'Collected:': 'વસૂલ:',
      'SLA:': 'SLA:',
      'Filter menu...': 'મેનુ શોધો...',
      'Sign In to Portal': 'પોર્ટલમાં સાઇન ઇન કરો',
      'Company Code (Optional)': 'કંપની કોડ (વૈકલ્પિક)',
      'Mobile / Username / Email': 'મોબાઇલ / યુઝરનેમ / ઇમેઇલ',
      'Password': 'પાસવર્ડ',
      'Sign In with Email OTP': 'ઇમેઇલ OTP થી સાઇન ઇન કરો',
      'Forgot Password?': 'પાસવર્ડ ભૂલી ગયા?',
      '6-Digit Email OTP Verification': '6-અંક ઇમેઇલ OTP ચકાસણી',
      'Category Match': 'શ્રેણી મેચ',
      'Other Cat': 'અન્ય શ્રેણી',
      'Address / Area:': 'સરનામું / વિસ્તાર:',
      'Open Pin in Google Maps ↗': 'ગૂગલ મેપમાં ખોલો ↗',
      'No GPS ping yet': 'હજુ GPS પિંગ નથી',
      'km away': 'કિમી દૂર',
      'No matching options': 'કોઈ વિકલ્પ મળ્યો નથી',
      'Search options...': 'વિકલ્પો શોધો...',
      '1. Accepted': '1. સ્વીકાર્યું',
      '2. Status': '2. સ્થિતિ',
      '3. Tech Stock & Fee': '3. સ્ટોક અને ફી',
      '4. Bill UPI QR': '4. બિલ UPI QR',
      '5. OTP & Close': '5. OTP અને બંધ',
      'Work note / technical findings...': 'કામની નોંધ / ટેકનિકલ વિગત...',
      'Spare parts deduct only from your assigned': 'સ્પેર પાર્ટ્સ ફક્ત તમારા સોંપેલ',
      'after Office/Admin approval. Service charge:': 'માંથી ઓફિસ/એડમિન મંજૂરી પછી કપાશે. સર્વિસ ચાર્જ:',
      'Ready': 'તૈયાર',
      'No spare parts added yet for this job.': 'આ જોબ માટે હજુ કોઈ સ્પેર પાર્ટ ઉમેરેલ નથી.',
      'Loading Tech Customer View & Job Workflow...': 'ગ્રાહક વિગત અને કાર્ય પ્રક્રિયા લોડ થઈ રહી છે...',
      'Step 1 Required:': 'પગલું 1 જરૂરી:',
      'Tickets': 'ટિકિટ',
      'Pay & Bills': 'બિલ અને ચૂકવણી',
      'My Complaints': 'મારી ફરિયાદો',
      'Service Tickets & OTP Progress': 'સર્વિસ ટિકિટ અને OTP પ્રગતિ',
      'Notifications & Reminders': 'સૂચનાઓ અને રિમાઇન્ડર',
      'Appliance Service History': 'ઉપકરણ સર્વિસ ઇતિહાસ',
      'Active Service Tickets': 'સક્રિય સર્વિસ ટિકિટ',
      'Outstanding / Due Bill': 'બાકી બિલ રકમ',
      'Track Tickets': 'ટિકિટ ટ્રેક કરો',
      'Pay Now': 'હમણાં ચૂકવો',
      'Pay Due Now': 'બાકી ચૂકવો',
      'All Bills': 'બધા બિલ',
      'All Paid': 'બધા ચૂકવાયેલ',
      'All Settled': 'કોઈ બાકી નથી',
      'Rate Your Recent Service Visit': 'તમારી તાજેતરની સર્વિસને રેટિંગ આપો',
      'Rate Tech': 'ટેકનિશિયન રેટ કરો',
      'Rating Pending': 'રેટિંગ બાકી',
      'My Appliances': 'મારા ઉપકરણો',
      'History': 'ઇતિહાસ',
      'Service': 'સર્વિસ',
      'Back': 'પાછા',
      'Upcoming Service Reminder & AMC Alerts': 'આગામી સર્વિસ રિમાઇન્ડર અને AMC એલર્ટ',
      'No open tickets right now.': 'હાલમાં કોઈ ખુલ્લી ટિકિટ નથી.',
      'No active service tickets found.': 'કોઈ સક્રિય સર્વિસ ટિકિટ મળી નથી.',
      'No complaints logged yet.': 'હજુ કોઈ ફરિયાદ નોંધાઈ નથી.',
      'Outstanding Balance Due': 'કુલ બાકી રકમ',
      'Assigned Technician': 'નિયુક્ત ટેકનિશિયન',
      'Completion Timestamp': 'કામ પૂર્ણ સમય',
      'Issue Resolved': 'સમસ્યા નિરાકરણ',
      'Work Performed / Technical Resolution:': 'કરેલ કામ / ટેકનિકલ ઉકેલ:',
      'Materials & Spare Parts Used:': 'વપરાયેલ સ્પેર પાર્ટ્સ અને સામગ્રી:',
      'Mandatory Technician Rating (Required Before Closing)': 'ફરજિયાત ટેકનિશિયન રેટિંગ (બંધ કરતા પહેલા જરૂરી)',
      'Submit Mandatory Review': 'ફરજિયાત રિવ્યુ સબમિટ કરો',
      'Share Your 5-Star Experience on Google Reviews': 'Google Reviews પર તમારો 5-સ્ટાર અનુભવ શેર કરો',
      'Post on Google Reviews': 'Google Reviews પર પોસ્ટ કરો',
      'Close Summary': 'સારાંશ બંધ કરો',
      'Subscription Expired': 'સબ્સ્ક્રિપ્શન સમાપ્ત થઈ ગયું છે',
      'Tenant Access Restricted': 'કંપની પોર્ટલ એક્સેસ પ્રતિબંધિત',
      'Go to Your Company Workspace': 'તમારા કંપની વર્કસ્પેસ પર જાઓ',
      'Search company name, code or owner email…': 'કંપનીનું નામ, કોડ અથવા માલિકનો ઈમેલ શોધો…',
      'Primary Brand Color': 'પ્રાથમિક બ્રાન્ડ રંગ',
      'Accent Brand Color': 'એક્સેન્ટ બ્રાન્ડ રંગ',
      'Company White-Label Logo URL': 'કંપની વ્હાઇટ-લેબલ લોગો URL',
      'Promotional Offer Banner (Customer App)': 'પ્રમોશનલ ઓફર બેનર (ગ્રાહક એપ)',
      'App Promo Banners & Offers': 'એપ પ્રોમો બેનર અને ઓફર્સ',
      'Target Audience Customer': 'લક્ષિત ગ્રાહક',
      'All Customers (Company-Wide)': 'બધા ગ્રાહકો (સંપૂર્ણ કંપની)',
      'CTA Button Label': 'બટન ટેક્સ્ટ',
      'CTA Screen Action': 'બટન સ્ક્રીન એક્શન',
      'Banner Accent Theme': 'બેનર રંગ થીમ',
      'Promotional Offer Subtitle / Description': 'ઓફર ઉપશીર્ષક / વિગત',
      'Google Review Redirect URL (4–5 Star Customer Rating)': 'Google રિવ્યુ રીડાયરેક્ટ લિંક (4-5 સ્ટાર ગ્રાહક રેટિંગ)',
      'Purchased': 'ખરીદ તારીખ',
      'Warranty Until': 'વોરંટી માન્યતા',
      'Past Visits': 'પાછલી મુલાકાત',
      'Work Performed:': 'કરેલ કામ:',
      'Technician:': 'ટેકનિશિયન:',
      'Details': 'વિગતો',
      'Appliance & Issue': 'ઉપકરણ અને સમસ્યા',
      'Area / Zone': 'વિસ્તાર / ઝોન',
      'Call technician': 'ટેકનિશિયનને કોલ કરો',
      'Close': 'બંધ કરો',
      'Completion': 'પૂર્ણતા',
      'Customer (360)': 'ગ્રાહક (360)',
      'Date range filters': 'તારીખ શ્રેણી ફિલ્ટર',
      'Filter by Appliance or Category': 'ઉપકરણ અથવા શ્રેણી મુજબ ફિલ્ટર કરો',
      'Filter by Area': 'વિસ્તાર મુજબ ફિલ્ટર કરો',
      'Filter complaints by status': 'સ્થિતિ મુજબ ફરિયાદો ફિલ્ટર કરો',
      'Filter technicians': 'ટેકનિશિયન ફિલ્ટર કરો',
      'From Date': 'શરૂઆતની તારીખ',
      'Google Map Preview': 'Google મેપ પૂર્વાવલોકન',
      'No complaints recorded yet.': 'હજુ સુધી કોઈ ફરિયાદ નોંધાઈ નથી.',
      'OTP:': 'OTP:',
      'OTP: Awaiting': 'OTP: રાહ જોવાઈ રહી છે',
      'Open full-screen interactive Google dispatch map': 'પૂર્ણ-સ્ક્રીન ઇન્ટરેક્ટિવ Google ડિસ્પેચ મેપ ખોલો',
      'Parts logged': 'પાર્ટ્સ નોંધાયેલ',
      'Scheduled jobs completed': 'શેડ્યૂલ કરેલ કાર્યો પૂર્ણ',
      'Search any complaint below by ticket no., customer, mobile, area or issue, open Customer 360, or verify 6-digit OTP directly.': 'નીચે ટિકિટ નં., ગ્રાહક, મોબાઇલ, વિસ્તાર અથવા સમસ્યા દ્વારા કોઈપણ ફરિયાદ શોધો, ગ્રાહક 360 ખોલો, અથવા સીધો 6-અંકનો OTP ચકાસો.',
      'Search complaints': 'ફરિયાદો શોધો',
      'Search ticket, customer, mobile…': 'ટિકિટ, ગ્રાહક, મોબાઇલ શોધો…',
      'Status & 6-Digit OTP': 'સ્થિતિ અને 6-અંકનો OTP',
      'Technician': 'ટેકનિશિયન',
      'Tickets by status': 'સ્થિતિ મુજબ ટિકિટો',
      'To Date': 'અંતિમ તારીખ',
      'Update / Verify OTP': 'અપડેટ / OTP ચકાસો',
      '6-Digit Login OTP': '6-અંકનો લોગિન OTP',
      'AD Care Welcome Splash': 'AD Care સ્વાગત સ્ક્રીન',
      'AD Care · Home Water & Appliance Care': 'AD Care · હોમ વોટર અને ઉપકરણ સંભાળ',
      'Address Label': 'સરનામાનું લેબલ',
      'App Language': 'એપ ભાષા',
      'Back to Password Sign In': 'પાસવર્ડ સાઇન ઇન પર પાછા જાઓ',
      'Back to Sign In': 'સાઇન ઇન પર પાછા જાઓ',
      'Book': 'બુક કરો',
      'Call Customer Support:': 'ગ્રાહક સપોર્ટને કોલ કરો:',
      'City': 'શહેર',
      'Complete Street / Flat / Society Address': 'પૂરું શેરી / ફ્લેટ / સોસાયટી સરનામું',
      'Confirm New Password': 'નવો પાસવર્ડ કન્ફર્મ કરો',
      'Country': 'દેશ',
      'Create new easy password': 'નવો સરળ પાસવર્ડ બનાવો',
      'Customer App Navigation': 'ગ્રાહક એપ નેવિગेशन',
      'Customer Home Appliance Care': 'ગ્રાહક ઘરેલુ ઉપકરણ સંભાળ',
      'Enter 10-digit mobile number or ID': '10-અંકનો મોબાઇલ નંબર અથવા ID દાખલ કરો',
      'Enter 6-digit OTP': '6-અંકનો OTP દાખલ કરો',
      'Featured Offers': 'ખાસ ઓફર્સ',
      'Have a Company Code? (Optional)': 'શું તમારી પાસે કંપની કોડ છે? (વૈકલ્પિક)',
      'Issue': 'સમસ્યા',
      'Live complaint log': 'લાઇવ ફરિયાદ લોગ',
      'Map Pin Latitude': 'મેપ પિન અક્ષાંશ',
      'Map Pin Longitude': 'મેપ પિન રેખાંશ',
      'Mobile Number or Registered Email': 'મોબાઇલ નંબર અથવા નોંધાયેલ ઇમેઇલ',
      'My Profile': 'મારી પ્રોફાઇલ',
      'New Password (Min 6 Chars)': 'નવો પાસવર્ડ (ઓછામાં ઓછા 6 અક્ષરો)',
      'Next Offer': 'આગળની ઓફર',
      'Notifications': 'સૂચનાઓ',
      'OTP': 'OTP',
      'Office': 'ઓફિસ',
      'Open': 'ખુલ્લું',
      'Optional S/N': 'વૈકલ્પિક સીરીયલ નંબર',
      'Pin': 'પિન',
      'Pincode': 'પિનકોડ',
      'Previous Offer': 'પાછલી ઓફર',
      'Pure Water & Appliance Care': 'શુદ્ધ પાણી અને ઉપકરણ સંભાળ',
      'Pure Water & Home Appliance Care': 'શુદ્ધ પાણી અને ઘરેલુ ઉપકરણ સંભાળ',
      'Re-enter new password': 'નવો પાસવર્ડ ફરીથી દાખલ કરો',
      'Receive a instant 6-digit login code on your registered email via company SMTP.': 'કંપની SMTP દ્વારા તમારા નોંધાયેલા ઇમેઇલ પર તરત 6-અંકનો લોગિન કોડ મેળવો.',
      'Registered Mobile Number or Email': 'નોંધાયેલ મોબાઇલ નંબર અથવા ઇમેઇલ',
      'Save Address & Pin': 'સરનામું અને પિન સાચવો',
      'Select any appliance from Home to view service history and spare parts used.': 'સર્વિસ ઇતિહાસ અને વપરાયેલા સ્પેર પાર્ટ્સ જોવા માટે હોમમાંથી કોઈપણ ઉપકરણ પસંદ કરો.',
      'Send 6-Digit Login OTP': '6-અંકનો લોગિન OTP મોકલો',
      'Service Status Progress': 'સર્વિસ સ્થિતિ પ્રગતિ',
      'Set as Default Address': 'ડિફોલ્ટ સરનામા તરીકે સેટ કરો',
      'Shop / Branch': 'દુકાન / શાખા',
      'Show or hide password': 'પાસવર્ડ બતાવો અથવા છુપાવો',
      'Sign In via Email OTP': 'ઇમેઇલ OTP દ્વારા સાઇન ઇન કરો',
      'Sign Out of AD Care': 'AD Care માંથી સાઇન આઉટ કરો',
      'State': 'રાજ્ય',
      'Track live service visits, inspect AMC coverage, download approved GST bills & book doorstep support in seconds.': 'લાઇવ સર્વિસ મુલાકાત ટ્રેક કરો, AMC કવરેજ તપાસો, મંજૂર GST બિલ ડાઉનલોડ કરો અને સેકન્ડોમાં ડોરસ્ટેપ સપોર્ટ બુક કરો.',
      'Verify OTP & Sign In': 'OTP ચકાસો અને સાઇન ઇન કરો',
      'Verify the 6-digit code sent to your registered email or mobile alert.': 'તમારા નોંધાયેલા ઇમેઇલ અથવા મોબાઇલ એલર્ટ પર મોકલેલ 6-અંકનો કોડ ચકાસો.',
      'Welcome Splash': 'સ્વાગત સ્ક્રીન',
      'WhatsApp Support Desk': 'WhatsApp સપોર્ટ ડેસ્ક',
      '6-Digit Email OTP': '6-અંકનો ઇમેઇલ OTP',
      'AD Field': 'AD Field',
      'AD Field Welcome Splash': 'AD Field સ્વાગત સ્ક્રીન',
      'AD Field · Fresh Water Specialist App': 'AD Field · ફ્રેશ વોટર સ્પેશિયાલિસ્ટ એપ',
      'Back to Field Sign In': 'ફીલ્ડ સાઇન ઇન પર પાછા જાઓ',
      'Continue to Field Sign In': 'ફીલ્ડ સાઇન ઇન પર આગળ વધો',
      'Create new field password': 'નવો ફીલ્ડ પાસવર્ડ બનાવો',
      'Enter tech username, email or mobile': 'ટેક યુઝરનેમ, ઇમેઇલ અથવા મોબાઇલ દાખલ કરો',
      'Enter tech username, mobile or email': 'ટેક યુઝરનેમ, મોબાઇલ અથવા ઇમેઇલ દાખલ કરો',
      'Enter your field password': 'તમારો ફીલ્ડ પાસવર્ડ દાખલ કરો',
      'Field Team Sign In': 'ફીલ્ડ ટીમ સાઇન ઇન',
      'Filter Commission List': 'કમિશન યાદી ફિલ્ટર કરો',
      'Forgot Password / Reset OTP?': 'પાસવર્ડ ભૂલી ગયા / રીસેટ OTP?',
      'New Password (Min 8 Chars)': 'નવો પાસવર્ડ (ઓછામાં ઓછા 8 અક્ષરો)',
      'Open Active Job Steps': 'સક્રિય જોબ પગલાં ખોલો',
      'Punch in for daily duty, navigate to doorstep jobs, log assigned spare parts, collect exact UPI QR payments & verify 6-digit OTPs.': 'દૈનિક ડ્યુટી માટે પંચ ઇન કરો, ડોરસ્ટેપ જોબ પર નેવિગેટ કરો, ફાળવેલા સ્પેર પાર્ટ્સ નોંધો, ચોક્કસ UPI QR ચુકવણી એકત્રિત કરો અને 6-અંકના OTP ચકાસો.',
      'Send 6-Digit Email OTP': '6-અંકનો ઇમેઇલ OTP મોકલો',
      'Sign In to Field App': 'ફીલ્ડ એપમાં સાઇન ઇન કરો',
      'Smart Field Dispatch & Instant Job Closure': 'સ્માર્ટ ફીલ્ડ ડિસ્પેચ અને તાત્કાલિક જોબ સમાપ્તિ',
      'Technician App Navigation': 'ટેકનિશિયન એપ નેવિગेशन',
      'Technician Email OTP': 'ટેકનિશિયન ઇમેઇલ OTP',
      'Technician Field Portal': 'ટેકનિશિયન ફીલ્ડ પોર્ટલ',
      'Technician ID / Mobile / Username': 'ટેકનિશિયન ID / મોબાઇલ / યુઝરનેમ',
      'Technician Username, Mobile or Email': 'ટેકનિશિયન યુઝરનેમ, મોબાઇલ અથવા ઇમેઇલ',
      'Verify OTP & Continue': 'OTP ચકાસો અને આગળ વધો',
      'Verify the 6-digit OTP sent to your registered email address.': 'તમારા નોંધાયેલા ઇમેઇલ સરનામે મોકલેલ 6-અંકનો OTP ચકાસો.',
      'AD Universe': 'AD Universe',
      'AD Universe home': 'AD Universe હોમ',
      'Close navigation': 'નેવિગેશન બંધ કરો',
      'Portal sign in': 'પોર્ટલ સાઇન ઇન',
      'Product navigation': 'પ્રોડક્ટ નેવિગેશન',
      'Site navigation': 'સાઇટ નેવિગેશન',
      'Portal Access': 'પોર્ટલ એક્સેસ',
      'WordPress Login': 'WordPress લોગિન',
      'Water Purifier': 'વોટર પ્યુરિફાયર',
      'RO Water Purifier': 'RO વોટર પ્યુરિફાયર',
      'Alkaline RO Purifier': 'આલ્કલાઇન RO પ્યુરિફાયર',
      'Air Conditioner': 'એર કન્ડિશનર',
      'Window AC': 'વિન્ડો AC',
      'Geyser': 'ગીઝર',
      'Gas Geyser': 'ગેસ ગીઝર',
      'Water Cooler': 'વોટર કૂલર',
      'Water Dispenser': 'વોટર ડિસ્પેન્સર',
      'Chimney': 'ચિમની',
      'Kitchen Chimney': 'કિચન ચિમની',
      'Filter Change': 'ફિલ્ટર બદલાવ',
      'Membrane Replacement': 'મેમ્બ્રેન બદલાવ',
      'Leakage Repair': 'લીકેજ રિપેર',
      'TDS Issue': 'TDS સમસ્યા',
      'No Power': 'પાવર આવતો નથી',
      '(Offline)': '(ઓફલાઇન)',
      '(Online)': '(ઓનલાઇન)',
      '+ Add Appliance': '+ ઉપકરણ ઉમેરો',
      'AD Universe · Tax Invoice': 'AD Universe · ટેક્સ ઇન્વોઇસ',
      'AMC:': 'AMC:',
      'Actions': 'ક્રિયાઓ',
      'Active Paid': 'સક્રિય ચૂકવેલ',
      'All Categories': 'બધી શ્રેણીઓ',
      'All Dates': 'બધી તારીખો',
      'All Months': 'બધા મહિના',
      'All Statuses': 'બધી સ્થિતિઓ',
      'Already Paid via UPI? Submit 12-Digit UTR / Ref #': 'UPI દ્વારા ચૂકવણી કરી દીધી? 12-અંકનો UTR / સંદર્ભ # સબમિટ કરો',
      'Appliance': 'ઉપકરણ',
      'Assembly Checkpoints': 'એસેમ્બલી ચેકપોઇન્ટ્સ',
      'Category & Issue': 'શ્રેણી અને સમસ્યા',
      'Category & Serial': 'શ્રેણી અને સીરીયલ',
      'Click details for full breakdown': 'સંપૂર્ણ વિગતો માટે વિગતો પર ક્લિક કરો',
      'Complete Street / House / Shop Address': 'પૂરું શેરી / ઘર / દુકાન સરનામું',
      'Completed / Closed': 'પૂર્ણ / બંધ',
      'Copy ID & Password': 'ID અને પાસવર્ડ કોપી કરો',
      'Could not load appliance history.': 'ઉપકરણ ઇતિહાસ લોડ થઈ શક્યો નહીં.',
      'Could not load complaint details.': 'ફરિયાદ વિગતો લોડ થઈ શકી નહીં.',
      'Customer Login Ready': 'ગ્રાહક લોગિન તૈયાર',
      'Customer Technician Rating:': 'ગ્રાહક ટેકનિશિયન રેટિંગ:',
      'Delete': 'કાઢી નાખો',
      'GPS Pin': 'GPS પિન',
      'Grand Total:': 'કુલ સરવાળો:',
      'Inspect': 'તપાસો',
      'Invoice No:': 'ઇન્વોઇસ નં.:',
      'Live Technicians Hidden': 'લાઇવ ટેકનિશિયન છુપાયેલા',
      'Loading complete appliance service history...': 'સંપૂર્ણ ઉપકરણ સર્વિસ ઇતિહાસ લોડ થઈ રહ્યો છે...',
      'Loading service breakdown & messages...': 'સર્વિસ વિગતો અને સંદેશા લોડ થઈ રહ્યા છે...',
      'Map Latitude': 'મેપ અક્ષાંશ',
      'Map Longitude': 'મેપ રેખાંશ',
      'Map Pin:': 'મેપ પિન:',
      'No complaint pins match this Date / Area / Category filter.': 'આ તારીખ / વિસ્તાર / શ્રેણી ફિલ્ટર સાથે કોઈ ફરિયાદ પિન મેળ ખાતો નથી.',
      'No components listed.': 'કોઈ ઘટકો સૂચિબદ્ધ નથી.',
      'No past complaints or service visits recorded for this appliance yet.': 'આ ઉપકરણ માટે હજુ સુધી કોઈ પાછલી ફરિયાદ અથવા સર્વિસ મુલાકાત નોંધાયેલ નથી.',
      'Open Month Breakdown': 'મહિનાની વિગત ખોલો',
      '360 View': '360 દૃશ્ય',
      'Accounts & GSTR': 'હિસાબ અને GSTR',
      'Activate': 'સક્રિય કરો',
      'Activate Member': 'સભ્ય સક્રિય કરો',
      'Active Customers': 'સક્રિય ગ્રાહકો',
      'Add CRM Lead': 'CRM લીડ ઉમેરો',
      'Add Inventory SKU': 'ઇન્વેન્ટરી SKU ઉમેરો',
      'Add Supplier': 'સપ્લાયર ઉમેરો',
      'Add Technician': 'ટેકનિશિયન ઉમેરો',
      'Address Line 1': 'સરનામું લાઇન 1',
      'All Appliances / Issues': 'બધા ઉપકરણો / સમસ્યાઓ',
      'All Complaints & OTP': 'બધી ફરિયાદો અને OTP',
      'All Complaints & OTP Queue': 'બધી ફરિયાદો અને OTP કતાર',
      '1 Year (12 Months)': '1 વર્ષ (12 મહિના)',
      '2 Years (24 Months)': '2 વર્ષ (24 મહિના)',
      '3 Years (36 Months)': '3 વર્ષ (36 મહિના)',
      '6 Months': '6 મહિના',
      '12 Months': '12 મહિના',
      '24 Months': '24 મહિના',
      '1 Year (12 Months Warranty)': '1 વર્ષ (12 મહિનાની વોરંટી)',
      '2 Years (24 Months Warranty)': '2 વર્ષ (24 મહિનાની વોરંટી)',
      '3 Years (36 Months Warranty)': '3 વર્ષ (36 મહિનાની વોરંટી)',
      '6 Months Warranty': '6 મહિનાની વોરંટી',
      '10-Digit Mobile': '10-અંકનો મોબાઇલ',
      '10-digit mobile': '10-અંકનો મોબાઇલ',
      'Add Address': 'સરનામું ઉમેરો',
      'New Custom Role': 'નવી કસ્ટમ ભૂમિકા',
      'New Company': 'નવી કંપની',
      'Admin': 'એડમિન',
      'Staff': 'સ્ટાફ',
      'Settings': 'સેટિંગ્સ',
      'Reports': 'રિપોર્ટ્સ',
      'Cancel': 'રદ કરો',
      'Submit': 'સબમિટ કરો',
      'Filter': 'ફિલ્ટર',
      'Export CSV': 'CSV નિકાસ કરો',
      'Download': 'ડાઉનલોડ કરો',
      'All Branches (Consolidated HQ)': 'બધી શાખાઓ (એકત્રિત HQ)',
      'Branches & HQ Hierarchy': 'શાખાઓ અને HQ હાયરાર્કી',
      'Inter-Branch Stock Transfer': 'આંતર-શાખા સ્ટોક ટ્રાન્સફર',
      'Stock Movement Ledger': 'સ્ટોક મૂવમેન્ટ લેજર',
      'Immutable Stock Movement Audit Ledger': 'અપરિવર્તનીય સ્ટોક મૂવમેન્ટ ઓડિટ લેજર',
      'Branch Code (Auto if blank)': 'શાખા કોડ (ખાલી હોય તો આપમેળે)',
      'Branch Code (Auto-resolved if blank)': 'શાખા કોડ (ખાલી હોય તો આપમેળે)',
      'Assign Branch *': 'શાખા ફાળવો *',
      'Stock Branch / Store *': 'સ્ટોક શાખા / સ્ટોર *',
      'Assigned Branch *': 'ફાળવેલ શાખા *',
      'Source Branch *': 'સોર્સ શાખા *',
      'Destination Branch *': 'ડેસ્ટિનેશન શાખા *',
      'Transfer Qty *': 'ટ્રાન્સફર જથ્થો *',
      'Dispatch Stock Transfer (In-Transit)': 'સ્ટોક ટ્રાન્સફર મોકલો (માર્ગમાં)',
      'Accept / Receive': 'સ્વીકારો / મેળવો',
      'Create / Update Company Branch': 'કંપની શાખા બનાવો / અપડેટ કરો',
      'Save Branch Details': 'શાખાની વિગતો સાચવો',
      'MAIN / HQ': 'મુખ્ય / HQ',
      'Sub-Branch': 'પેટા-શાખા',
      'Book Screen': 'બુકિંગ સ્ક્રીન',
      'Banner Style': 'બેનર સ્ટાઇલ',
      'Warm Terracotta': 'વોર્મ ટેરાકોટા',
      'Ocean Teal': 'ઓશન ટીલ',
      'Royal Indigo': 'રોયલ ઇન્ડિગો',
      'Fresh Emerald': 'ફ્રેશ એમરાલ્ડ',
      'Image URL (optional)': 'ઇમેજ URL (વૈકલ્પિક)',
      'Switch Bill to Pay:': 'ચુકવણી માટે બિલ પસંદ કરો:',
      'Close Summary': 'સારાંશ બંધ કરો',
      'Post on Google Reviews': 'Google રિવ્યૂ પર પોસ્ટ કરો',
      'Rating Pending': 'રેટિંગ બાકી',
      'Link Previous / Original Complaint (Repeat Call)': 'અગાઉની / મૂળ ફરિયાદ લિંક કરો (રિપીટ કોલ)',
      'Link Previous / Original Complaint (Optional — Repeat Issue)': 'અગાઉની / મૂળ ફરિયાદ લિંક કરો (વૈકલ્પિક — ફરીથી સમસ્યા)',
      'Tech Categories (Linked to Master Appliance Categories)': 'ટેક કેટેગરીઝ (માસ્ટર ઉપકરણ કેટેગરી સાથે લિંક)',
      'Customer ↔ Office Thread': 'ગ્રાહક ↔ ઓફિસ થ્રેડ',
      'Technician ↔ Office Thread': 'ટેકનિશિયન ↔ ઓફિસ થ્રેડ',
      'Hidden from Customer': 'ગ્રાહકથી છુપાયેલ',
      'In-Progress': 'કામ ચાલુ છે',
      'Verify 6-Digit OTP & Mark Completed': '6-અંકનો OTP ચકાસી પૂર્ણ કરો',
      'All Vadodara': 'સમગ્ર વડોદરા',
      'My Location': 'મારું સ્થાન'
    }
  };

  function safeStorageGet(k, def) {
    try { return window.localStorage.getItem(k) || def; } catch (e) { return def; }
  }
  function safeStorageSet(k, v) {
    try { window.localStorage.setItem(k, v); } catch (e) {}
  }

  /* ========================================================================
     1. DARK / LIGHT THEME ENGINE
     ======================================================================== */
  var ThemeEngine = {
    getTheme: function () {
      var cur = document.documentElement.getAttribute('data-theme');
      if (cur === 'dark' || cur === 'light') return cur;
      return safeStorageGet(THEME_KEY, 'dark');
    },
    setTheme: function (mode) {
      var next = (mode === 'dark') ? 'dark' : 'light';
      document.documentElement.setAttribute('data-theme', next);
      safeStorageSet(THEME_KEY, next);
      var meta = document.querySelector('meta[name="theme-color"]');
      if (meta) meta.setAttribute('content', next === 'dark' ? '#19171d' : '#fbfaf9');
      document.querySelectorAll('[data-ad-theme-toggle]').forEach(function (btn) {
        var icon = btn.querySelector('i');
        var lbl = btn.querySelector('span');
        if (icon) icon.className = next === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
        if (lbl) {
          lbl.textContent = I18nEngine.t(next === 'dark' ? 'Light' : 'Dark');
        }
        btn.setAttribute('aria-pressed', next === 'light' ? 'true' : 'false');
      });
    },
    toggle: function () {
      this.setTheme(this.getTheme() === 'dark' ? 'light' : 'dark');
    }
  };

  /* ========================================================================
     2. 3-LANGUAGE i18n ENGINE (EN / HI / GU) WITH LOSSLESS ROUND-TRIP
     ======================================================================== */
  var applyingI18n = false;
  var TEXT_NODE_ORIG = typeof WeakMap !== 'undefined' ? new WeakMap() : null;

  function translatePhrase(dict, raw) {
    var trimmed = String(raw || '').replace(/[\u2018\u2019]/g, "'").replace(/\s+/g, ' ').trim();
    if (!trimmed) return raw;
    if (dict[trimmed]) return dict[trimmed];
    if (trimmed.endsWith(' *')) {
      var core = trimmed.slice(0, -2).trim();
      if (dict[core]) return dict[core] + ' *';
    }
    var mHi = trimmed.match(/^Hi,\s*(.+)$/);
    if (mHi && dict['Hi,']) {
      return dict['Hi,'] + ' ' + mHi[1];
    }
    var mBracket = trimmed.match(/^(.+?)\s+\[([^\]]+)\]$/);
    if (mBracket && dict[mBracket[2]]) {
      return (dict[mBracket[1]] || mBracket[1]) + ' [' + dict[mBracket[2]] + ']';
    }
    var mCount = trimmed.match(/^(.+?)\s*\((\d+)\)$/);
    if (mCount && dict[mCount[1]]) {
      return dict[mCount[1]] + ' (' + mCount[2] + ')';
    }
    var mParens = trimmed.match(/^(.+?)\s*\(([^()]+)\)$/);
    if (mParens && dict[mParens[2]] && !/^\d+$/.test(mParens[2])) {
      return (dict[mParens[1]] || mParens[1]) + ' (' + dict[mParens[2]] + ')';
    }
    var mMon = trimmed.match(/^(January|February|March|April|May|June|July|August|September|October|November|December)\s+(\d{4})$/);
    if (mMon && dict[mMon[1]]) {
      return dict[mMon[1]] + ' ' + mMon[2];
    }
    var mCJ = trimmed.match(/^(\d+)\s+Completed Jobs$/);
    if (mCJ && dict['Completed Jobs suffix']) return mCJ[1] + ' ' + dict['Completed Jobs suffix'];
    var mPen = trimmed.match(/^(\d+)\s+Pending$/);
    if (mPen && dict['Pending suffix']) return mPen[1] + ' ' + dict['Pending suffix'];
    var mAct = trimmed.match(/^(\d+)\s+Active$/);
    if (mAct && dict['Active suffix']) return mAct[1] + ' ' + dict['Active suffix'];
    var mOn = trimmed.match(/^(\d+)\s+online\s*\/\s*(\d+)\s+total$/i);
    if (mOn && dict['OnlineTotalFmt']) return dict['OnlineTotalFmt'].replace('{a}', mOn[1]).replace('{b}', mOn[2]);
    var mRt = trimmed.match(/^Today's routes \((\d+)\)$/);
    if (mRt && dict['TodayRoutesFmt']) return dict['TodayRoutesFmt'].replace('{a}', mRt[1]);
    var mMap = trimmed.match(/^(\d+)\s+complaints?\s*\+\s*(\d+)\s+live tech pins\s*[•·]\s*Click to expand Google Map$/i);
    if (mMap && dict['MapCaptionFmt']) return dict['MapCaptionFmt'].replace('{a}', mMap[1]).replace('{b}', mMap[2]);
    var mMrp = trimmed.match(/^MRP\s*(₹\s*[\d,]+(?:\.\d+)?)$/i);
    if (mMrp && dict['MRP']) return dict['MRP'] + ' ' + mMrp[1];
    var mIss = trimmed.match(/^Issued:\s*(.+)$/i);
    if (mIss && dict['Issued:']) return dict['Issued:'] + ' ' + mIss[1];
    var mPa = trimmed.match(/^Pending Approval:\s*(.+)$/i);
    if (mPa && dict['Pending Approval:']) return dict['Pending Approval:'] + ' ' + mPa[1];
    var mParts = trimmed.match(/^Parts:\s*(₹\s*[\d,]+(?:\.\d+)?)$/i);
    if (mParts && dict['Parts']) return dict['Parts'] + ': ' + mParts[1];
    var mSla = trimmed.match(/^SLA:\s*(.+)$/i);
    if (mSla && dict['SLA:']) return dict['SLA:'] + ' ' + mSla[1];
    var mAlerts = trimmed.match(/^(\d+)\s+Alerts$/i);
    if (mAlerts && dict['Alerts']) return mAlerts[1] + ' ' + dict['Alerts'];
    if (trimmed.endsWith(':') && trimmed.length > 1) {
      var colonCore = trimmed.slice(0, -1).trim();
      var colonTr = translatePhrase(dict, colonCore);
      if (colonTr !== colonCore) return colonTr + ':';
    }
    if (trimmed.endsWith('...') && trimmed.length > 3) {
      var dotsCore = trimmed.slice(0, -3).trim();
      var dotsTr = translatePhrase(dict, dotsCore);
      if (dotsTr !== dotsCore) return dotsTr + '…';
    }
    if (trimmed.endsWith('…') && trimmed.length > 1) {
      var ellCore = trimmed.slice(0, -1).trim();
      var ellTr = translatePhrase(dict, ellCore);
      if (ellTr !== ellCore) return ellTr + '…';
    }
    if (trimmed.indexOf(' · ') !== -1) {
      var parts = trimmed.split(' · ');
      var changed = false;
      var trParts = parts.map(function (seg) {
        var s = seg.trim();
        var trSeg = translatePhrase(dict, s);
        if (trSeg !== s) {
          changed = true;
          return trSeg;
        }
        return s;
      });
      if (changed) return trParts.join(' · ');
    }
    if (trimmed.indexOf(' — ') !== -1) {
      var dParts = trimmed.split(' — ');
      var dChanged = false;
      var dTrParts = dParts.map(function (seg) {
        var s = seg.trim();
        var trSeg = translatePhrase(dict, s);
        if (trSeg !== s) {
          dChanged = true;
          return trSeg;
        }
        return s;
      });
      if (dChanged) return dTrParts.join(' — ');
    }
    if (trimmed.startsWith('← ')) {
      var rp = trimmed.slice(2).trim();
      if (dict[rp]) return '← ' + dict[rp];
    }
    if (trimmed.endsWith(' →')) {
      var lp = trimmed.slice(0, -2).trim();
      if (dict[lp]) return dict[lp] + ' →';
    }
    if (trimmed.startsWith('+ ')) {
      var pp = trimmed.slice(2).trim();
      if (dict[pp]) return '+ ' + dict[pp];
    }
    if (trimmed.endsWith(' ↗')) {
      var ap = trimmed.slice(0, -2).trim();
      if (dict[ap]) return dict[ap] + ' ↗';
    }
    return raw;
  }

  var I18nEngine = {
    getLang: function () {
      var l = safeStorageGet(LANG_KEY, 'en');
      return (l === 'hi' || l === 'gu') ? l : 'en';
    },
    t: function (text) {
      var lang = this.getLang();
      var raw = String(text || '').trim();
      if (!raw || lang === 'en') return text;
      var dict = I18N_MAP[lang] || {};
      return translatePhrase(dict, raw);
    },
    setLang: function (lang) {
      var next = (lang === 'hi' || lang === 'gu') ? lang : 'en';
      safeStorageSet(LANG_KEY, next);
      document.documentElement.setAttribute('data-lang', next);
      document.documentElement.setAttribute('lang', next);
      document.querySelectorAll('[data-ad-lang-btn]').forEach(function (btn) {
        var active = btn.getAttribute('data-ad-lang-btn') === next;
        btn.classList.toggle('active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      this.applyDom(document.body);
      ThemeEngine.setTheme(ThemeEngine.getTheme());
      if (window.ADSearchSelect) window.ADSearchSelect.refreshPlaceholders();
    },
    applyDom: function (root) {
      if (!root || applyingI18n) return;
      applyingI18n = true;
      try {
        var lang = this.getLang();
        var dict = I18N_MAP[lang] || {};

        // 1. Placeholders
        root.querySelectorAll('input[placeholder], textarea[placeholder]').forEach(function (el) {
          var orig = el.getAttribute('data-i18n-ph');
          if (!orig) {
            orig = el.getAttribute('placeholder') || '';
            el.setAttribute('data-i18n-ph', orig);
          }
          el.setAttribute('placeholder', (lang === 'en') ? orig : translatePhrase(dict, orig));
        });

        // 1b. Tooltips, aria-labels & input buttons
        root.querySelectorAll('[title]').forEach(function (el) {
          if (el.closest('.ad-lang-switch') || el.closest('[data-ad-theme-toggle]')) return;
          var origT = el.getAttribute('data-i18n-title');
          if (origT === null) {
            origT = el.getAttribute('title') || '';
            if (!origT) return;
            el.setAttribute('data-i18n-title', origT);
          }
          el.setAttribute('title', (lang === 'en') ? origT : translatePhrase(dict, origT));
        });
        root.querySelectorAll('[aria-label]').forEach(function (el) {
          if (el.closest('.ad-lang-switch') || el.closest('[data-ad-theme-toggle]')) return;
          var origA = el.getAttribute('data-i18n-aria');
          if (origA === null) {
            origA = el.getAttribute('aria-label') || '';
            if (!origA) return;
            el.setAttribute('data-i18n-aria', origA);
          }
          el.setAttribute('aria-label', (lang === 'en') ? origA : translatePhrase(dict, origA));
        });
        root.querySelectorAll('input[type="submit"][value], input[type="button"][value]').forEach(function (el) {
          var origV = el.getAttribute('data-i18n-val');
          if (origV === null) {
            origV = el.value || '';
            if (!origV) return;
            el.setAttribute('data-i18n-val', origV);
          }
          el.value = (lang === 'en') ? origV : translatePhrase(dict, origV);
        });

        // 2. Native <select> options (combobox syncs automatically via ADSearchSelect.refreshPlaceholders)
        root.querySelectorAll('select option').forEach(function (opt) {
          var orig = opt.getAttribute('data-i18n-orig');
          if (orig === null) {
            orig = opt.textContent.trim();
            if (!orig) return;
            opt.setAttribute('data-i18n-orig', orig);
          }
          opt.textContent = (lang === 'en') ? orig : translatePhrase(dict, orig);
        });

        // 3. Explicit data-i18n-orig elements (e.g. dynamic breadcrumbs)
        root.querySelectorAll('[data-i18n-orig]').forEach(function (el) {
          if (el.tagName === 'OPTION' || el.closest('.ad-lang-switch') || el.closest('[data-ad-theme-toggle]')) return;
          if (!Array.prototype.every.call(el.childNodes, function (n) { return n.nodeType === 3; })) return;
          var orig = el.getAttribute('data-i18n-orig');
          if (!orig) return;
          el.textContent = (lang === 'en') ? orig : translatePhrase(dict, orig);
        });

        // 4. Lossless TreeWalker across ALL UI text nodes (buttons with icons, KPI labels, badges, tables, modals, subheads)
        var skipTags = { SCRIPT: 1, STYLE: 1, NOSCRIPT: 1, CODE: 1, PRE: 1, TEXTAREA: 1, OPTION: 1, SELECT: 1 };
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
        var textNodes = [];
        var cur;
        while ((cur = walker.nextNode())) {
          var p = cur.parentElement;
          if (!p || skipTags[p.tagName]) continue;
          if (p.closest('.ad-lang-switch') || p.closest('[data-ad-theme-toggle]') || p.classList.contains('ad-combo-label') || p.hasAttribute('data-i18n-orig')) continue;
          if (!cur.nodeValue || !cur.nodeValue.trim()) continue;
          textNodes.push(cur);
        }
        textNodes.forEach(function (tn) {
          var orig = TEXT_NODE_ORIG ? TEXT_NODE_ORIG.get(tn) : null;
          if (orig === undefined || orig === null) {
            orig = tn.nodeValue;
            if (TEXT_NODE_ORIG) TEXT_NODE_ORIG.set(tn, orig);
            if (tn.parentElement && tn.parentElement.childNodes.length === 1 && !tn.parentElement.getAttribute('data-ad-orig')) {
              tn.parentElement.setAttribute('data-ad-orig', orig.trim());
            }
          }
          if (lang === 'en') {
            if (tn.nodeValue !== orig) tn.nodeValue = orig;
            return;
          }
          var mWs = orig.match(/^(\s*)(.*?)(\s*)$/);
          var lead = mWs ? mWs[1] : '';
          var core = mWs ? mWs[2] : orig.trim();
          var trail = mWs ? mWs[3] : '';
          var tr = translatePhrase(dict, core);
          var nextVal = (tr !== core) ? (lead + tr + trail) : orig;
          if (tn.nodeValue !== nextVal) tn.nodeValue = nextVal;
        });
      } finally {
        applyingI18n = false;
      }
      if (window.ADSearchSelect) window.ADSearchSelect.refreshPlaceholders();
    }
  };

  /* ========================================================================
     3. UNIVERSAL SEARCHABLE COMBOBOX (Upgrades EVERY <select> automatically)
     ======================================================================== */
  var activeCombo = null;
  var sharedMenu = null;
  var lastComboWinWidth = window.innerWidth || 0;

  function ensureSharedMenu() {
    if (sharedMenu) return sharedMenu;
    sharedMenu = document.createElement('div');
    sharedMenu.className = 'ad-combo-menu';
    sharedMenu.setAttribute('aria-hidden', 'true');
    sharedMenu.innerHTML =
      '<div class="ad-combo-search-wrap"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input type="search" class="ad-combo-search" placeholder="Search options..."></div>' +
      '<div class="ad-combo-list" role="listbox"></div>';
    document.body.appendChild(sharedMenu);

    var searchInput = sharedMenu.querySelector('.ad-combo-search');
    searchInput.addEventListener('input', function () {
      if (activeCombo) renderMenuOptions(activeCombo, searchInput.value);
    });
    searchInput.addEventListener('keydown', function (e) {
      if (!activeCombo) return;
      var items = Array.prototype.slice.call(sharedMenu.querySelectorAll('.ad-combo-opt'));
      var idx = items.findIndex(function (el) { return el.classList.contains('is-highlighted'); });
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        idx = Math.min(items.length - 1, idx + 1);
        highlightOption(items, idx);
      } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        idx = Math.max(0, idx - 1);
        highlightOption(items, idx);
      } else if (e.key === 'Enter') {
        e.preventDefault();
        var pick = items[idx >= 0 ? idx : 0];
        if (pick) pick.click();
      } else if (e.key === 'Escape') {
        e.preventDefault();
        e.stopPropagation();
        var trigger = activeCombo.trigger;
        closeCombo();
        trigger.focus();
      }
    });

    sharedMenu.addEventListener('click', function (e) {
      e.stopPropagation();
    });
    sharedMenu.addEventListener('pointerdown', function (e) {
      e.stopPropagation();
    });

    document.addEventListener('click', function (e) {
      if (!activeCombo || !sharedMenu || !sharedMenu.classList.contains('open')) return;
      if (e.target && !document.contains(e.target)) return;
      if (sharedMenu.contains(e.target)) return;
      if (activeCombo.wrapper.contains(e.target)) return;
      closeCombo();
    });
    window.addEventListener('resize', function () {
      var curW = window.innerWidth || 0;
      if (Math.abs(curW - lastComboWinWidth) > 2) {
        lastComboWinWidth = curW;
        closeCombo();
      } else if (activeCombo && sharedMenu && sharedMenu.classList.contains('open')) {
        positionComboMenu(activeCombo, sharedMenu);
      }
    });
    return sharedMenu;
  }

  function highlightOption(items, idx) {
    items.forEach(function (el, i) {
      el.classList.toggle('is-highlighted', i === idx);
      if (i === idx && el.scrollIntoView) el.scrollIntoView({ block: 'nearest' });
    });
  }

  function closeCombo() {
    if (sharedMenu) {
      sharedMenu.classList.remove('open');
      sharedMenu.setAttribute('aria-hidden', 'true');
    }
    if (activeCombo) {
      activeCombo.wrapper.classList.remove('open');
      activeCombo.trigger.setAttribute('aria-expanded', 'false');
    }
    activeCombo = null;
  }

  function positionComboMenu(combo, menu) {
    if (!combo || !combo.trigger || !menu) return;
    var rect = combo.trigger.getBoundingClientRect();
    var vw = Math.max(document.documentElement.clientWidth || 0, window.innerWidth || 0);
    var vh = (window.visualViewport && window.visualViewport.height) ? window.visualViewport.height : window.innerHeight;
    var maxW = Math.max(180, vw - 16);
    var width = Math.min(Math.max(rect.width, 220), maxW);
    var left = Math.max(8, Math.min(rect.left, vw - width - 8));
    menu.style.width = width + 'px';
    menu.style.maxWidth = maxW + 'px';
    menu.style.left = left + 'px';

    var list = menu.querySelector('.ad-combo-list');
    var searchH = 52;
    var spaceBelow = vh - rect.bottom - 10;
    var spaceAbove = rect.top - 10;
    var placeAbove = (spaceBelow < 185 && spaceAbove > spaceBelow);
    var avail = Math.max(116, placeAbove ? spaceAbove : spaceBelow);
    if (list) {
      list.style.maxHeight = Math.min(240, Math.max(96, avail - searchH - 12)) + 'px';
    }
    var menuH = menu.offsetHeight || 220;
    if (placeAbove) {
      menu.style.top = Math.max(8, rect.top - menuH - 6) + 'px';
    } else {
      menu.style.top = Math.max(8, Math.min(vh - menuH - 8, rect.bottom + 6)) + 'px';
    }
  }

  function renderMenuOptions(combo, query) {
    var menu = ensureSharedMenu();
    var list = menu.querySelector('.ad-combo-list');
    var q = String(query || '').trim().toLowerCase();
    var sel = combo.select;
    var curVal = sel.value;
    list.innerHTML = '';
    var matched = 0;

    Array.prototype.forEach.call(sel.options, function (opt) {
      var text = opt.textContent || opt.label || '';
      var metaParts = [opt.dataset && opt.dataset.code, opt.dataset && opt.dataset.mobile, opt.dataset && opt.dataset.area, opt.dataset && opt.dataset.city, opt.dataset && opt.dataset.state, opt.dataset && opt.dataset.pincode, opt.dataset && opt.dataset.gstin].filter(Boolean);
      var hay = [text, opt.value].concat(metaParts).join(' ').toLowerCase();
      if (q && hay.indexOf(q) === -1) {
        return;
      }
      matched++;
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'ad-combo-opt' + (opt.value === curVal ? ' is-selected' : '');
      btn.setAttribute('role', 'option');
      var body = document.createElement('span');
      body.className = 'ad-combo-opt-body';
      var segments = opt.value ? String(text).split(' · ') : [text];
      if (segments.length > 1) {
        var titleEl = document.createElement('span');
        titleEl.className = 'ad-combo-opt-title';
        titleEl.textContent = I18nEngine.t(segments[0]);
        var subEl = document.createElement('span');
        subEl.className = 'ad-combo-opt-sub';
        subEl.textContent = segments.slice(1).join(' · ');
        body.appendChild(titleEl);
        body.appendChild(subEl);
      } else {
        body.textContent = I18nEngine.t(text);
      }
      btn.appendChild(body);
      if (opt.value === curVal) {
        var ico = document.createElement('i');
        ico.className = 'fa-solid fa-check';
        ico.setAttribute('aria-hidden', 'true');
        btn.appendChild(ico);
      }
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        sel.value = opt.value;
        sel.dispatchEvent(new Event('change', { bubbles: true }));
        syncTriggerLabel(combo);
        closeCombo();
      });
      list.appendChild(btn);
    });

    if (matched === 0) {
      var empty = document.createElement('div');
      empty.className = 'ad-combo-empty';
      empty.textContent = I18nEngine.t('No matching options');
      list.appendChild(empty);
    }
  }

  function syncTriggerLabel(combo) {
    var sel = combo.select;
    var opt = sel.options[sel.selectedIndex] || sel.options[0];
    var txt = opt ? opt.textContent : '';
    combo.labelEl.textContent = I18nEngine.t(txt);
  }

  function openCombo(combo) {
    if (!combo || !combo.select || combo.select.disabled) {
      closeCombo();
      return;
    }
    if (activeCombo === combo && sharedMenu && sharedMenu.classList.contains('open')) {
      closeCombo();
      return;
    }
    closeCombo();
    activeCombo = combo;
    combo.wrapper.classList.add('open');
    combo.trigger.setAttribute('aria-expanded', 'true');

    var menu = ensureSharedMenu();
    (combo.trigger.closest('dialog[open]') || document.body).appendChild(menu);
    var search = menu.querySelector('.ad-combo-search');
    search.placeholder = I18nEngine.t('Search options...');
    search.value = '';
    renderMenuOptions(combo, '');

    menu.classList.add('open');
    menu.setAttribute('aria-hidden', 'false');
    positionComboMenu(combo, menu);

    var isFinePointer = !!(window.matchMedia && window.matchMedia('(pointer: fine)').matches);
    if (isFinePointer) {
      window.setTimeout(function () {
        try { search.focus(); } catch (err) {}
      }, 20);
    }
  }

  var SearchSelect = {
    enhanceAll: function (root) {
      var scope = root || document;
      scope.querySelectorAll('select').forEach(function (sel) {
        if (sel.getAttribute('data-ad-enhanced') === '1' || sel.getAttribute('data-no-search') === '1') return;
        if (sel.multiple || (sel.size && sel.size > 1)) return;
        sel.setAttribute('data-ad-enhanced', '1');
        var isCompact = sel.classList.contains('compact-sel');

        var wrap = document.createElement('div');
        wrap.className = 'ad-combo' + (isCompact ? ' compact-sel' : '');

        var trig = document.createElement('button');
        trig.type = 'button';
        trig.className = 'ad-combo-trigger';
        trig.setAttribute('aria-haspopup', 'listbox');
        trig.setAttribute('aria-expanded', 'false');
        trig.disabled = !!sel.disabled;
        wrap.classList.toggle('is-disabled', !!sel.disabled);

        var lbl = document.createElement('span');
        lbl.className = 'ad-combo-label';
        var icons = document.createElement('span');
        icons.className = 'ad-combo-icons';
        icons.innerHTML = '<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><i class="fa-solid fa-chevron-down" aria-hidden="true"></i>';

        trig.appendChild(lbl);
        trig.appendChild(icons);

        sel.parentNode.insertBefore(wrap, sel);
        if (sel.hasAttribute('required')) {
          sel.removeAttribute('required');
          sel.setAttribute('data-ad-required', '1');
        }
        sel.classList.add('ad-combo-native-hidden');
        sel.setAttribute('tabindex', '-1');
        sel.setAttribute('aria-hidden', 'true');
        sel.style.pointerEvents = 'none';
        wrap.appendChild(sel);
        wrap.appendChild(trig);

        var combo = { select: sel, wrapper: wrap, trigger: trig, labelEl: lbl };
        syncTriggerLabel(combo);

        trig.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();
          if (sel.disabled) return;
          wrap.classList.remove('is-invalid');
          openCombo(combo);
        });
        sel.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();
          if (sel.disabled) return;
          wrap.classList.remove('is-invalid');
          openCombo(combo);
        });
        sel.addEventListener('change', function () {
          wrap.classList.remove('is-invalid');
          syncTriggerLabel(combo);
        });
        sel._adCombo = combo;
      });
    },
    refreshPlaceholders: function () {
      document.querySelectorAll('select[data-ad-enhanced="1"]').forEach(function (sel) {
        if (sel._adCombo) {
          sel._adCombo.trigger.disabled = !!sel.disabled;
          sel._adCombo.wrapper.classList.toggle('is-disabled', !!sel.disabled);
          syncTriggerLabel(sel._adCombo);
        }
      });
    },
    syncSelect: function (sel) {
      if (sel && sel._adCombo) {
        sel._adCombo.trigger.disabled = !!sel.disabled;
        sel._adCombo.wrapper.classList.toggle('is-disabled', !!sel.disabled);
        if (sel.disabled && activeCombo === sel._adCombo) closeCombo();
        syncTriggerLabel(sel._adCombo);
      }
    }
  };

  /* ========================================================================
     4. GLOBAL CUSTOMER SEARCH AND DIRECTORY FILTERS
     ======================================================================== */
  function safeHtml(v) {
    return String(v == null ? '' : v).replace(/[<>&"]/g, function (ch) {
      return { '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[ch];
    });
  }

  function filterCustomerDirectory(q) {
    var needle = String(q || '').trim().toLowerCase();
    document.querySelectorAll('#adCustomer360Table tbody tr').forEach(function (tr) {
      var txt = (tr.textContent || '').toLowerCase();
      tr.style.display = (!needle || txt.indexOf(needle) !== -1) ? '' : 'none';
    });
  }

  var _adJobsStatusFilter = 'all';
  var _adJobsQueryFilter = '';

  function applyJobsTableFilters() {
    document.querySelectorAll('#adJobsQueueTable tbody tr[data-job-status]').forEach(function (tr) {
      var st = tr.getAttribute('data-job-status') || '';
      var txt = (tr.textContent || '').toLowerCase();
      var stOk = (_adJobsStatusFilter === 'all' || _adJobsStatusFilter === 'open' ? (_adJobsStatusFilter === 'open' ? !['Closed', 'Cancelled', 'OTP Verified'].includes(st) : true) : st === _adJobsStatusFilter);
      var qOk = (!_adJobsQueryFilter || txt.indexOf(_adJobsQueryFilter) !== -1);
      tr.style.display = (stOk && qOk) ? '' : 'none';
    });
  }

  function filterJobsTable(status, btn) {
    _adJobsStatusFilter = status || 'all';
    if (btn && btn.parentNode) {
      btn.parentNode.querySelectorAll('.cat-chip').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
    }
    applyJobsTableFilters();
  }

  function filterJobsQuery(q) {
    _adJobsQueryFilter = String(q || '').trim().toLowerCase();
    applyJobsTableFilters();
  }

  var _globalSearchTimer = null;
  var _globalSearchSeq = 0;
  function globalTopSearch(q) {
    if (_globalSearchTimer) {
      clearTimeout(_globalSearchTimer);
      _globalSearchTimer = null;
    }
    var raw = String(q || '').trim();
    var needle = raw.toLowerCase();
    var shell = document.querySelector('.ad-portal-shell');
    var portalRole = shell ? (shell.getAttribute('data-portal-role') || '') : '';
    var isOwnerPortal = portalRole === 'platform';

    if (!isOwnerPortal) {
      filterCustomerDirectory(needle);
    }
    if (document.getElementById('pubFeatureGrid') && window.ADUniverseUI && window.ADUniverseUI.searchPublicFeatures) {
      window.ADUniverseUI.searchPublicFeatures(needle);
    }
    var drop = document.getElementById('adTopSearchDrop');
    if (!drop) return;
    if (!needle) {
      drop.classList.remove('open');
      drop.innerHTML = '';
      return;
    }

    if (isOwnerPortal) {
      var cos = (Array.isArray(window.AD_OWNER_COMPANIES) ? window.AD_OWNER_COMPANIES : []).filter(function (co) {
        return ((co.name || '') + ' ' + (co.company_code || '') + ' ' + (co.owner_email || '') + ' ' + (co.company_slug || '')).toLowerCase().indexOf(needle) !== -1;
      }).slice(0, 10);
      if (!cos.length) {
        drop.classList.remove('open');
        drop.innerHTML = '';
      } else {
        drop.innerHTML = cos.map(function (co) {
          return '<button type="button" class="ad-topsearch-item" onclick="ADERP && ADERP.loadCompanyToEdit && ADERP.loadCompanyToEdit(' + Number(co.id) + ')"><span><strong>' + safeHtml(co.name || co.company_code || ('Company #' + co.id)) + '</strong> (' + safeHtml(co.company_code || '') + ')</span><small>' + safeHtml([co.owner_email, co.package_tier].filter(Boolean).join(' · ')) + '</small></button>';
        }).join('');
        drop.classList.add('open');
      }
      var mySeqOwner = ++_globalSearchSeq;
      _globalSearchTimer = setTimeout(async function () {
        if (!window.ADERP || typeof window.ADERP.callNoReload !== 'function') return;
        var res = await window.ADERP.callNoReload('global_search', { query: raw, portal_context: 'owner' }, { silent: true });
        if (mySeqOwner !== _globalSearchSeq || !res || !res.success || !Array.isArray(res.companies)) return;
        if (!res.companies.length) {
          drop.classList.remove('open');
          drop.innerHTML = '';
          return;
        }
        drop.innerHTML = res.companies.slice(0, 10).map(function (co) {
          return '<button type="button" class="ad-topsearch-item" onclick="ADERP && ADERP.loadCompanyToEdit && ADERP.loadCompanyToEdit(' + Number(co.id) + ')"><span><strong>' + safeHtml(co.name || co.company_code || ('Company #' + co.id)) + '</strong> (' + safeHtml(co.company_code || '') + ')</span><small>' + safeHtml([co.owner_email, co.package_tier].filter(Boolean).join(' · ')) + '</small></button>';
        }).join('');
        drop.classList.add('open');
      }, 220);
      return;
    }

    if (Array.isArray(window.AD_CUSTOMER_INDEX)) {
      var matches = window.AD_CUSTOMER_INDEX.filter(function (c) {
        return (c.name + ' ' + c.mobile + ' ' + c.code + ' ' + c.area).toLowerCase().indexOf(needle) !== -1;
      }).slice(0, 8);
      if (!matches.length) {
        drop.classList.remove('open');
        drop.innerHTML = '';
      } else {
        drop.innerHTML = matches.map(function (c) {
          return '<button type="button" class="ad-topsearch-item" onclick="ADERP && ADERP.openCustomer360(' + Number(c.id) + ')"><span><strong>' + safeHtml(c.name) + '</strong> (' + safeHtml(c.code) + ')</span><small>' + safeHtml(c.mobile) + '</small></button>';
        }).join('');
        drop.classList.add('open');
      }
    }
    var mySeqTenant = ++_globalSearchSeq;
    _globalSearchTimer = setTimeout(async function () {
      if (!window.ADERP || typeof window.ADERP.callNoReload !== 'function') return;
      var res = await window.ADERP.callNoReload('global_search', { query: raw, portal_context: portalRole || 'tenant' }, { silent: true });
      if (mySeqTenant !== _globalSearchSeq || !res || !res.success || res.scope !== 'tenant') return;
      var rowsHtml = [];
      (res.customers || []).forEach(function (c) {
        rowsHtml.push('<button type="button" class="ad-topsearch-item" onclick="ADERP && ADERP.openCustomer360(' + Number(c.id) + ')"><span><strong>' + safeHtml(c.full_name || c.customer_code) + '</strong> (' + safeHtml(c.customer_code || '') + ')</span><small>' + safeHtml(['Customer', c.mobile].filter(Boolean).join(' · ')) + '</small></button>');
      });
      (res.tickets || []).forEach(function (t) {
        rowsHtml.push('<button type="button" class="ad-topsearch-item" onclick="ADERP && ADERP.openComplaintDetail && ADERP.openComplaintDetail(' + Number(t.id) + ')"><span><strong>' + safeHtml(t.ticket_no || ('#' + t.id)) + '</strong></span><small>' + safeHtml(['Ticket', t.problem_category, t.customer_name].filter(Boolean).join(' · ')) + '</small></button>');
      });
      (res.appliances || []).forEach(function (a) {
        var cid = Number(a.customer_id || 0);
        var onclick = cid > 0 ? 'ADERP && ADERP.openCustomer360(' + cid + ')' : '';
        rowsHtml.push('<button type="button" class="ad-topsearch-item" onclick="' + onclick + '"><span><strong>' + safeHtml([a.brand, a.model_name].filter(Boolean).join(' ') || a.category || '') + '</strong></span><small>' + safeHtml(['Appliance', a.serial_number, a.customer_name].filter(Boolean).join(' · ')) + '</small></button>');
      });
      if (rowsHtml.length) {
        drop.innerHTML = rowsHtml.slice(0, 10).join('');
        drop.classList.add('open');
      }
    }, 220);
  }
  if (typeof window.adFilterJobsTable !== 'function') {
    window.adFilterJobsTable = filterJobsTable;
  }
  if (typeof window.adFilterJobsQuery !== 'function') {
    window.adFilterJobsQuery = filterJobsQuery;
  }

  var worldLocPromise = null;
  function loadWorldLocations() {
    if (worldLocPromise) return worldLocPromise;
    var fallback = {
      c: { 'India': { 'Gujarat': ['Vadodara', 'Ahmedabad', 'Surat', 'Rajkot', 'Bharuch', 'Anand', 'Gandhinagar'] } },
      a: {
        'Vadodara': [['Alkapuri', '390007'], ['Gotri', '390021'], ['Manjalpur', '390011'], ['Panigat', '390019'], ['Karelibaug', '390018'], ['Akota', '390020']],
        'Ahmedabad': [['Satellite', '380015'], ['Navrangpura', '380009'], ['Bopal', '380058']],
        'Surat': [['Adajan', '395009'], ['Vesu', '395007'], ['Varachha', '395006']]
      }
    };
    var url = window.AD_WORLD_LOCATIONS_URL;
    if (!url || !window.fetch) {
      worldLocPromise = Promise.resolve(mergeCustomLocations(fallback));
      return worldLocPromise;
    }
    worldLocPromise = fetch(url, { credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : fallback; })
      .then(function (data) { return mergeCustomLocations(data && data.c ? data : fallback); })
      .catch(function () { return mergeCustomLocations(fallback); });
    return worldLocPromise;
  }

  function mergeCustomLocations(base) {
    var tree = base && base.c ? base.c : {};
    var areas = base && base.a ? base.a : {};
    var customs = Array.isArray(window.AD_CUSTOM_LOCATIONS) ? window.AD_CUSTOM_LOCATIONS : [];
    customs.forEach(function (row) {
      var co = String(row.country || 'India').trim() || 'India';
      var st = String(row.state_name || '').trim();
      var ct = String(row.city_name || '').trim();
      var ar = String(row.area_name || '').trim();
      var pin = String(row.pincode || '').trim();
      if (!st) return;
      if (!tree[co]) tree[co] = {};
      if (!tree[co][st]) tree[co][st] = [];
      if (ct && tree[co][st].indexOf(ct) === -1) tree[co][st].unshift(ct);
      if (ct && ar) {
        if (!areas[ct]) areas[ct] = [];
        if (!areas[ct].some(function (x) { return x[0].toLowerCase() === ar.toLowerCase(); })) {
          areas[ct].unshift([ar, pin]);
        }
      }
    });
    return { c: tree, a: areas };
  }

  function fillSelectOptions(sel, items, preferred, extraCustomLabel) {
    if (!sel) return;
    sel.innerHTML = '';
    var chosen = '';
    items.forEach(function (item) {
      var val = typeof item === 'string' ? item : item.value;
      var lbl = typeof item === 'string' ? item : item.label;
      var opt = document.createElement('option');
      opt.value = val;
      opt.textContent = lbl;
      if (typeof item === 'object' && item.pincode) {
        opt.dataset.pincode = item.pincode;
      }
      if (preferred && val.toLowerCase() === String(preferred).toLowerCase()) {
        chosen = val;
      }
      sel.appendChild(opt);
    });
    if (extraCustomLabel) {
      var copt = document.createElement('option');
      copt.value = '__custom__';
      copt.textContent = extraCustomLabel;
      sel.appendChild(copt);
    }
    if (chosen) sel.value = chosen;
    else if (sel.options.length > 0) sel.selectedIndex = 0;
    SearchSelect.syncSelect(sel);
  }

  function initLocationCascades() {
    var groups = document.querySelectorAll('[data-ad-loc-group]');
    if (!groups.length) return;
    loadWorldLocations().then(function (geo) {
      var countries = Object.keys(geo.c).sort(function (a, b) {
        if (a === 'India') return -1;
        if (b === 'India') return 1;
        return a.localeCompare(b);
      });
      groups.forEach(function (grp) {
        if (grp._adLocInitialized) return;
        grp._adLocInitialized = true;
        var coSel = grp.querySelector('[data-ad-loc-role="country"]');
        var stSel = grp.querySelector('[data-ad-loc-role="state"]');
        var ctSel = grp.querySelector('[data-ad-loc-role="city"]');
        var arSel = grp.querySelector('[data-ad-loc-role="area"]');
        var pinInp = grp.querySelector('[data-ad-loc-role="pincode"]');
        if (!coSel || !stSel || !ctSel) return;

        var customAreaInp = null;
        if (arSel) {
          customAreaInp = document.createElement('input');
          customAreaInp.type = 'text';
          customAreaInp.className = 'clean-input';
          customAreaInp.placeholder = 'Enter custom Area / Locality';
          customAreaInp.style.marginTop = '6px';
          customAreaInp.hidden = true;
          arSel.closest('.universe-form-field').appendChild(customAreaInp);
        }

        function syncAreas(prefArea) {
          if (!arSel) return;
          var city = ctSel.value || '';
          var rawAreas = geo.a[city] || [];
          var opts = rawAreas.map(function (pair) { return { value: pair[0], label: pair[1] ? (pair[0] + ' (' + pair[1] + ')') : pair[0], pincode: pair[1] || '' }; });
          if (!opts.length && city) {
            opts.push({ value: city + ' Central', label: city + ' Central', pincode: '' });
            opts.push({ value: city + ' Main Road', label: city + ' Main Road', pincode: '' });
          }
          var allowCustom = arSel.name === 'area';
          fillSelectOptions(arSel, opts, prefArea || arSel.dataset.adDefault || '', allowCustom ? '+ Type Other / Custom Area...' : '');
          handleAreaPick();
        }

        function handleAreaPick() {
          if (!arSel) return;
          var selOpt = arSel.options[arSel.selectedIndex];
          if (arSel.value === '__custom__' && customAreaInp) {
            arSel.removeAttribute('name');
            customAreaInp.setAttribute('name', 'area');
            customAreaInp.required = true;
            customAreaInp.hidden = false;
          } else {
            if (customAreaInp) {
              customAreaInp.removeAttribute('name');
              customAreaInp.required = false;
              customAreaInp.hidden = true;
            }
            if (!arSel.getAttribute('name') && ['customer', 'edit_customer', 'admin_addr', 'cust_addr'].includes(grp.dataset.adLocGroup)) {
              arSel.setAttribute('name', 'area');
            }
            if (pinInp && selOpt && selOpt.dataset && selOpt.dataset.pincode) {
              pinInp.value = selOpt.dataset.pincode;
            }
          }
        }

        function syncCities(prefCity, prefArea) {
          var co = coSel.value || 'India';
          var st = stSel.value || '';
          var cities = (geo.c[co] && geo.c[co][st]) ? geo.c[co][st] : [st || co];
          fillSelectOptions(ctSel, cities, prefCity || ctSel.dataset.adDefault || '');
          syncAreas(prefArea);
        }

        function syncStates(prefState, prefCity, prefArea) {
          var co = coSel.value || 'India';
          var states = geo.c[co] ? Object.keys(geo.c[co]).sort() : [];
          fillSelectOptions(stSel, states, prefState || stSel.dataset.adDefault || '');
          syncCities(prefCity, prefArea);
        }

        grp._adLocSetValues = function (vals) {
          vals = vals || {};
          coSel.dataset.adDefault = vals.country || 'India';
          stSel.dataset.adDefault = vals.state || '';
          ctSel.dataset.adDefault = vals.city || '';
          if (arSel) arSel.dataset.adDefault = vals.area || '';
          fillSelectOptions(coSel, countries, vals.country || 'India');
          syncStates(vals.state || '', vals.city || '', vals.area || '');
          if (pinInp && vals.pincode) pinInp.value = vals.pincode;
        };

        fillSelectOptions(coSel, countries, coSel.dataset.adDefault || 'India');
        syncStates(stSel.dataset.adDefault || 'Gujarat', ctSel.dataset.adDefault || 'Vadodara', arSel ? arSel.dataset.adDefault : '');

        coSel.addEventListener('change', function () { syncStates('', '', ''); });
        stSel.addEventListener('change', function () { syncCities('', ''); });
        ctSel.addEventListener('change', function () { syncAreas(''); });
        if (arSel) arSel.addEventListener('change', handleAreaPick);
      });
    });
  }

  function initRedesign() {
    ThemeEngine.setTheme(ThemeEngine.getTheme());
    I18nEngine.setLang(I18nEngine.getLang());
    SearchSelect.enhanceAll(document);
    initLocationCascades();
    installCustomerProfile();

    if (typeof MutationObserver !== 'undefined' && document.body) {
      var i18nRaf = 0;
      var i18nQueue = new Set();
      var i18nObserver = new MutationObserver(function (mutations) {
        if (applyingI18n || I18nEngine.getLang() === 'en') return;
        for (var i = 0; i < mutations.length; i++) {
          var added = mutations[i].addedNodes;
          for (var j = 0; j < added.length; j++) {
            var nd = added[j];
            if (nd && nd.nodeType === 1 && !nd.closest('.ad-lang-switch')) {
              i18nQueue.add(nd);
            }
          }
        }
        if (i18nQueue.size && !i18nRaf) {
          i18nRaf = window.requestAnimationFrame(function () {
            i18nRaf = 0;
            var batch = Array.from(i18nQueue);
            i18nQueue.clear();
            batch.forEach(function (el) {
              if (document.body.contains(el)) I18nEngine.applyDom(el);
            });
          });
        }
      });
      i18nObserver.observe(document.body, { childList: true, subtree: true });
    }

    // Prevent silent HTML5 validation failure on hidden enhanced <select data-ad-required="1">
    document.addEventListener('submit', function (e) {
      var form = e.target;
      if (!form || !form.querySelectorAll) return;
      var bad = null;
      form.querySelectorAll('select[data-ad-required="1"]').forEach(function (sel) {
        if (!bad && (!sel.value || String(sel.value).trim() === '')) {
          bad = sel;
        }
      });
      if (bad && bad._adCombo) {
        e.preventDefault();
        e.stopImmediatePropagation();
        bad._adCombo.wrapper.classList.add('is-invalid');
        if (window.ADUniverseUI && window.ADUniverseUI.showToast) {
          window.ADUniverseUI.showToast('Please select: ' + (bad._adCombo.labelEl.textContent || 'a required option'));
        }
        openCombo(bad._adCombo);
        return false;
      }
    }, true);

    if (window.ADUniverseUI) {
      window.ADUniverseUI.copyText = function (txt) {
        var val = String(txt || '');
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(val).then(function () {
            window.ADUniverseUI.showToast('Copied: ' + val);
          }).catch(function () {
            window.ADUniverseUI.showToast('Copied: ' + val);
          });
        } else {
          window.ADUniverseUI.showToast('Copied: ' + val);
        }
      };
    }

    if (window.ADERP && window.ADERP._send) {
      var origSend = window.ADERP._send.bind(window.ADERP);
      window.ADERP._send = async function (url, fd, reloadOnOk, opts) {
        var opName = (fd && typeof fd.get === 'function') ? String(fd.get('op') || '') : '';
        var isSilent = !!(opts && opts.silent) || opName === 'tech_gps_ping';
        var res = await origSend(url, fd, reloadOnOk, opts);
        var msgEl = document.getElementById('adErpToast');
        if (!isSilent && opName !== 'get_customer_360' && opName !== 'dashboard_data' && msgEl && msgEl.style.display === 'block' && msgEl.textContent && window.ADUniverseUI && window.ADUniverseUI.showToast) {
          window.ADUniverseUI.showToast(msgEl.textContent);
        }
        return res;
      };
    }

    var obsBusy = false;
    var obs = new MutationObserver(function (muts) {
      if (obsBusy) return;
      var hasNewElements = muts.some(function (m) {
        if (!m.addedNodes || !m.addedNodes.length) return false;
        for (var k = 0; k < m.addedNodes.length; k++) {
          if (m.addedNodes[k].nodeType === 1) return true;
        }
        return false;
      });
      if (!hasNewElements) return;
      obsBusy = true;
      obs.disconnect();
      try {
        SearchSelect.enhanceAll(document);
        if (I18nEngine.getLang() !== 'en') {
          I18nEngine.applyDom(document.body);
        }
      } finally {
        if (obs.takeRecords) obs.takeRecords();
        obsBusy = false;
        if (document.body) {
          obs.observe(document.body, { childList: true, subtree: true });
        }
      }
    });
    if (document.body) {
      obs.observe(document.body, { childList: true, subtree: true });
    }
  }

  window.adSwitchOverviewMode = function (mode, btn) {
    var an = document.getElementById('adOverviewAnalytical');
    var dt = document.getElementById('adOverviewDetailed');
    if (an) an.style.display = (mode === 'detailed') ? 'none' : '';
    if (dt) dt.style.display = (mode === 'detailed') ? '' : 'none';
    if (btn && btn.parentElement) {
      btn.parentElement.querySelectorAll('.ad-mode-btn').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
    }
  };

  window.adToggleNavSub = function (btn) {
    if (!btn) return;
    var sub = btn.nextElementSibling;
    if (sub && sub.classList.contains('ad-nav-sub')) {
      sub.classList.toggle('open');
    }
  };

  window.adFilterKanban = function (q) {
    var needle = String(q || '').trim().toLowerCase();
    document.querySelectorAll('#adKanbanBoard .ad-kanban-card').forEach(function (card) {
      var txt = (card.textContent || '').toLowerCase();
      card.style.display = (!needle || txt.indexOf(needle) !== -1) ? '' : 'none';
    });
  };

  function installCustomerProfile() {
    const panel = document.getElementById('erpTab_customer_profile');
    const erp = window.ADERP;
    if (!panel || !erp) return;

    const body = document.getElementById('adCust360Body');
    const heading = document.getElementById('adCust360Title');
    const name = document.getElementById('adCust360Name');
    const actions = document.getElementById('adCust360Actions');
    const crumb = document.getElementById('adPortalCrumb');
    const canManage = ['admin', 'crm', 'platform'].includes(panel.dataset.portalRole);
    const canSendCred = ['admin', 'crm'].includes(panel.dataset.portalRole);
    const canInvoice = ['admin', 'billing', 'platform'].includes(panel.dataset.portalRole);
    const switchTab = erp.switchTab.bind(erp);
    const moneyFormat = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: 2, minimumFractionDigits: 0 });
    const dateFormat = new Intl.DateTimeFormat('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    const monthFormat = new Intl.DateTimeFormat('en-IN', { month: 'short' });
    const formats = { money: (value) => moneyFormat.format(Number(value) || 0), value: (value) => safeHtml(value || '—') };
    let requestId = 0;
    let source = null;
    let selectedCustomer = null;
    let currentJobs = [];
    let whatsapp = '';
    let activeSubTab = 'all';

    function label(text) {
      return `<span data-ad-i18n>${safeHtml(text)}</span>`;
    }

    const glyphs = {
      ticket: 'M4 7h16v3a2 2 0 0 0 0 4v3H4v-3a2 2 0 0 0 0-4V7zm9 0v2m0 2v2m0 2v2',
      plus: 'M12 5v14M5 12h14',
      box: 'm12 3 9 5v8l-9 5-9-5V8l9-5zm0 9L3 8m9 4 9-4m-9 4v9',
      'calendar-days': 'M4 6h16v15H4zM4 10h16M8 3v5m8-5v5M8 14h1m6 0h1m-8 3h1m6 0h1',
      phone: 'M7 3 4 5c-.8 3 2.7 8.4 5.2 10.9S17 22 20 20l1-3-4-2-2 2c-3.2-1.1-5.9-3.8-7-7l2-2-3-5z',
      'location-dot': 'M19 10c0 4.2-7 10-7 10s-7-5.8-7-10a7 7 0 0 1 14 0zM12 7a3 3 0 1 0 0 6 3 3 0 0 0 0-6z',
      comment: 'M5 17l-2 4 5-2a8.5 8.5 0 1 0-3-2zm4-8c.4 2.5 2.5 4.6 5 5l1-1.2',
      ellipsis: 'M5 12h1m5 0h1m5 0h1',
      'temperature-high': 'M10 14V6a2 2 0 0 1 4 0v8a4 4 0 1 1-4 0zm2-4v6m5-9h3m-3 3h2',
      droplet: 'M12 3C9.8 6.8 5 10.5 5 14.5a7 7 0 1 0 14 0C19 10.5 14.2 6.8 12 3z',
      check: 'm5 12 4 4L19 6',
      'shield-halved': 'M12 3c2.7 2.1 5 2.8 8 3v5c0 4.7-3 7.6-8 10-5-2.4-8-5.3-8-10V6c3-.2 5.3-.9 8-3zm-3 9 2 2 4-4',
      'cart-shopping': 'M2 4h3l3 12h11l3-9H6m3 13a1 1 0 1 0 0 .01m8-.01a1 1 0 1 0 0 .01',
      cubes: 'm12 2 5 3v6l-5 3-5-3V5l5-3zm0 6 5-3m-5 3L7 5m5 3v6m-5-3-5 3v5l5 3 5-3v-5m5-3 5 3v5l-5 3-5-3m-5-2-5-3m5 3 5-3m-5 3v5m10-5 5-3m-5 3-5-3m5 3v5',
      'arrow-trend-up': 'm3 17 6-6 4 4 7-8m-5 0h5v5',
      'file-lines': 'M6 3h8l5 5v13H6zM14 3v6h5M9 13h7m-7 4h7',
      'file-invoice': 'M6 3h8l5 5v13H6zM14 3v6h5M9 12h7m-7 3h2m2 0h3m-7 3h7',
      receipt: 'M6 4h12v17l-3-2-3 2-3-2-3 2V4zm3 4h6m-6 4h6m-6 3h4',
      'chart-column': 'M3 20h18M5 16v-4h3v4zm6 0V8h3v8zm6 0V4h3v12z'
    };

    function icon(key) {
      return `<svg class="ad-customer-icon" width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${glyphs[key]}"/></svg>`;
    }

    function dateValue(raw) {
      const iso = String(raw || '').slice(0, 10);
      if (!/^\d{4}-\d{2}-\d{2}$/.test(iso) || iso === '0000-00-00') return null;
      const date = new Date(`${iso}T00:00:00`);
      return Number.isNaN(date.getTime()) ? null : date;
    }

    function dateLabel(raw) {
      const date = dateValue(raw);
      return date ? dateFormat.format(date) : '—';
    }

    function isCurrent(raw) {
      const date = dateValue(raw);
      if (!date) return false;
      date.setHours(23, 59, 59, 999);
      return date.getTime() >= Date.now();
    }

    function button(action, text, strong = false) {
      const types = { jobs: 'ticket', appliance: 'plus', customer: 'plus', invoice: 'plus', stock: 'box', amc: 'calendar-days' };
      return `<button type="button" class="ad-customer-btn${strong ? ' is-primary' : ''}" data-customer-action="${action}">${icon(types[action])}${label(text)}</button>`;
    }

    function pill(text, tone = '') {
      return `<span class="ad-customer-pill ${tone}" data-ad-i18n>${safeHtml(text)}</span>`;
    }

    function valuePill(value, text, tone = '') {
      return `<span class="ad-customer-pill ${tone}">${safeHtml(value)} ${label(text)}</span>`;
    }

    function panelCard(title, text, contents, options = {}) {
      const adornment = options.icon ? icon(options.icon) : '';
      return `<article class="ad-customer-card"><header class="ad-customer-card-head">
        ${adornment}<div><h3>${label(title)}${options.count == null ? '' : ` (${options.count})`}${options.code ? `<span class="ad-customer-code">${safeHtml(options.code)}</span>` : ''}</h3><p data-ad-i18n>${safeHtml(text)}</p></div>
        ${options.action || ''}</header>${contents}</article>`;
    }

    function kpi({ icon: glyph, title, value, note, tone = '' }) {
      return `<div class="ad-customer-kpi ${tone}">${icon(glyph)}<div><span>${title}</span><strong>${value}</strong>${note ? `<small>${note}</small>` : ''}</div></div>`;
    }

    function list(items, renderFn, empty, extraClass = '') {
      return items.length ? `<div class="ad-customer-list${extraClass ? ' ' + extraClass : ''}">${items.map(renderFn).join('')}</div>` : `<p class="ad-customer-empty" data-ad-i18n>${empty}</p>`;
    }

    function table(columns, rows, empty) {
      if (!rows.length) return `<p class="ad-customer-empty" data-ad-i18n>${empty}</p>`;
      return `<div class="ad-customer-table-wrap"><table class="ad-customer-table">
        <thead><tr>${columns.map((column) => `<th scope="col" data-ad-i18n>${column}</th>`).join('')}</tr></thead>
        <tbody>${rows.map((row) => `<tr>${row.map((cell) => `<td>${cell}</td>`).join('')}</tr>`).join('')}</tbody>
      </table></div>`;
    }

    function profileDetails(customer, appliance, points, addresses = []) {
      const initials = String(customer.full_name || 'AD').trim().split(/\s+/).slice(0, 2).map((part) => part.charAt(0).toUpperCase()).join('');
      const fullAddress = [customer.address || customer.site_details, customer.area, customer.city, customer.state_name, customer.country, customer.pincode].filter(Boolean).join(', ');
      const telephone = String(customer.mobile || '').replace(/[^+\d]/g, '');
      const digits10 = String(customer.mobile || '').replace(/\D/g, '').slice(-10);
      const portalId = customer.portal_login || digits10 || '—';
      const facts = [
        ['Portal Login ID', portalId],
        ['Category', appliance?.category],
        ['Brand / OEM', appliance?.brand],
        ['Area / City', [customer.area, customer.city].filter(Boolean).join(', ')],
        ['State / Country', [customer.state_name, customer.country, customer.pincode].filter(Boolean).join(', ')]
      ];
      const extras = [['Email', customer.email], ['Contact Person', customer.contact_person], ['Transport', customer.transport_info], ['Consignee', customer.consignee_info]].filter(([, value]) => value);
      const describe = (fields) => `<dl class="ad-customer-details">${fields.map(([key, value]) => `<div><dt data-ad-i18n>${key}</dt><dd>${formats.value(value)}</dd></div>`).join('')}</dl>`;
      const sendCredBtns = canSendCred
        ? `<div class="ad-customer-cred-card" id="adCust360SendCredWrap">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap;">
              <strong>${label('Send Portal Credentials')}</strong>
              <span class="ad-customer-pill">ID: ${formats.value(portalId)}</span>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:7px;">
              <button type="button" class="cat-chip active" data-send-cred-channel="whatsapp"><i class="fa-brands fa-whatsapp"></i> WhatsApp</button>
              <button type="button" class="cat-chip" data-send-cred-channel="sms"><i class="fa-solid fa-comment-sms"></i> SMS</button>
              <button type="button" class="cat-chip" data-send-cred-channel="email"><i class="fa-solid fa-envelope"></i> Email</button>
            </div>
            <div id="adCust360CredResult" hidden style="margin-top:8px;"></div>
          </div>`
        : '';
      const addrHtml = `<div style="margin-top:10px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
          <strong style="font-size:.78rem;">${label('Saved Addresses & Map Pins')} (${addresses.length})</strong>
          ${canManage ? `<button type="button" class="cat-chip" data-customer-action="edit_customer">${label('+ Manage Addresses')}</button>` : ''}
        </div>
        <div class="ad-customer-addr-chip-list">
          ${addresses.length ? addresses.map((ad) => {
            const txt = [ad.address_line, ad.area, ad.city, ad.pincode].filter(Boolean).join(', ');
            const pinUrl = (ad.lat && ad.lng) ? `https://maps.google.com/?q=${encodeURIComponent(ad.lat + ',' + ad.lng)}` : '';
            return `<div class="ad-customer-addr-row">
              <div><strong>${formats.value(ad.label || 'Home')}</strong> ${Number(ad.is_default) ? pill('Default', 'is-green') : ''}<br><small>${formats.value(txt)}</small></div>
              ${pinUrl ? `<a class="cat-chip" href="${safeHtml(pinUrl)}" target="_blank" rel="noopener">Pin ↗</a>` : ''}
            </div>`;
          }).join('') : `<div class="ad-customer-empty" style="font-size:.75rem;">${label('Primary address synced automatically.')}</div>`}
        </div>
      </div>`;
      return `<div class="ad-customer-contact">
          <div class="ad-customer-avatar" aria-hidden="true">${safeHtml(initials || 'AD')}</div>
          <div><div class="ad-customer-name"><strong>${formats.value(customer.full_name)}</strong>${Number(customer.is_active) ? pill('Active Customer', 'is-green') : pill('Inactive Customer')}</div>
          <p>${icon('phone')} ${formats.value(customer.mobile)}</p><p>${icon('location-dot')} ${formats.value(fullAddress)}</p></div>
        </div>
        <p class="ad-customer-credit">${label('GSTIN')} <strong>${formats.value(customer.gstin)}</strong> <span aria-hidden="true">|</span> ${label('Credit Limit')} <strong>${formats.money(customer.credit_limit)} (${Number(customer.credit_days) || 0}d)</strong> <span aria-hidden="true">|</span> ${label('Loyalty')} <strong>${Number(points) || 0} ${label('Pts')}</strong></p>
        ${describe(facts)}
        <div class="ad-customer-contact-actions">
          ${telephone ? `<a class="ad-customer-btn" href="tel:${safeHtml(telephone)}">${icon('phone')}${label('Call')}</a>` : ''}
          ${whatsapp ? `<a class="ad-customer-btn is-whatsapp" href="https://wa.me/${whatsapp}" target="_blank" rel="noopener noreferrer">${icon('comment')}${label('WhatsApp')}</a>` : ''}
          ${canManage ? button('jobs', 'New Ticket') : ''}
          ${extras.length ? `<details class="ad-customer-more"><summary class="ad-customer-btn">${icon('ellipsis')}${label('More')}</summary>${describe(extras)}</details>` : ''}
        </div>
        ${sendCredBtns}
        ${addrHtml}`;
    }

    function applianceCard(a) {
      const brand = String(a.brand || '');
      const model = String(a.model_name || '');
      const title = /^ad brio$/i.test(brand) && /^brio\b/i.test(model) ? `AD ${model}` : [brand, model].filter(Boolean).join(' ');
      const photo = a.photo_url || (/\bbrio\b/i.test(a.model_name || '') ? panel.dataset.brioPhoto : '');
      const securePhoto = /^(https?:\/\/|\/(?!\/))/i.test(photo) ? photo : '';
      const activeWarranty = isCurrent(a.warranty_until);
      const isAppActive = Number(a.is_active) !== 0;
      const activePill = isAppActive ? '' : pill('Deactivated', 'is-amber');
      const addrBadge = a.address_label ? pill(a.address_label) : '';
      const status = a.warranty_until ? (activeWarranty ? pill('Warranty Active', 'is-green') : pill('Warranty Expired', 'is-amber')) : '';
      const controls = canManage ? `<div class="ad-customer-app-actions"><button type="button" class="cat-chip" data-c360-edit-app="${Number(a.id)}">${label('Edit')}</button><button type="button" class="cat-chip" data-c360-toggle-app="${Number(a.id)}">${label(isAppActive ? 'Deactivate' : 'Activate')}</button></div>` : '';
      return `<div class="ad-customer-appliance${activeWarranty ? ' is-covered' : ''}${isAppActive ? '' : ' is-deactivated-app'}">
        <div class="ad-customer-appliance-photo">${securePhoto ? `<img src="${safeHtml(securePhoto)}" alt="" loading="lazy">` : icon(/geyser|heater/i.test(`${a.category} ${title}`) ? 'temperature-high' : 'droplet')}</div>
        <div><div class="ad-customer-item-title"><strong>${formats.value(title)}</strong>${addrBadge}${activePill}${status}</div>
        <p>${label('S/N')}: ${formats.value(a.serial_number)}</p><p class="ad-customer-item-foot"><span>${label('Purchase')}: ${dateLabel(a.purchase_date)}</span>${a.warranty_until ? `<span>${label('Until')}: ${dateLabel(a.warranty_until)}</span>` : ''}</p>${controls}</div>
      </div>`;
    }

    function jobStatus(job) {
      if (['Closed', 'OTP Verified', 'Completed'].includes(job.status)) return ['Completed', 'is-green'];
      if (job.status === 'Work Completed') return ['OTP Pending', 'is-amber'];
      if (['Accepted', 'On the Way', 'En Route', 'Arrived', 'In Repair', 'In Progress'].includes(job.status)) return ['In Progress', 'is-amber'];
      return [job.status || 'New', ''];
    }

    function jobCard(job) {
      const [status, tone] = jobStatus(job);
      return `<div class="ad-customer-job ${tone}"><span class="ad-customer-step" aria-hidden="true">${tone === 'is-green' ? icon('check') : ''}</span>
        <div><small>${dateLabel(job.created_at)} · ${formats.value(job.ticket_no)}</small><strong>${formats.value(job.problem_category)}</strong></div>${pill(status, tone)}
      </div>`;
    }

    function otpEligible(job) {
      return job.status === 'Work Completed' && !job.otp_verified_at && /^\d{6}$/.test(String(job.completion_otp || ''));
    }

    function otpFields() {
      const candidates = currentJobs.filter(otpEligible);
      if (!canManage || !candidates.length) {
        return `<div class="ad-customer-otp-note">${icon('shield-halved')}${label('Service Verification (6-Digit OTP)')}<small data-ad-i18n>No OTP awaiting verification.</small></div>`;
      }
      const ticketKey = candidates.length === 1
        ? `<input type="hidden" name="complaint_id" value="${Number(candidates[0].id)}"><strong>${formats.value(candidates[0].ticket_no)}</strong>`
        : `<label class="ad-customer-otp-select">${label('Ticket')}<select name="complaint_id" class="clean-input" required>${candidates.map((job) => `<option value="${Number(job.id)}">${formats.value(job.ticket_no)}</option>`).join('')}</select></label>`;
      return `<form id="adCustomerOtpForm" class="ad-customer-otp" autocomplete="off">
        <div class="ad-customer-otp-title">${icon('shield-halved')}${label('Service Verification (6-Digit OTP)')}${ticketKey}</div>
        <div class="ad-customer-otp-actions"><label class="ad-customer-otp-field">${label('6-Digit OTP')}<input class="clean-input ad-customer-otp-input" name="otp" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" placeholder="000000" required></label>
        <button type="submit" class="ad-customer-btn is-primary">${label('Verify OTP')}</button>${whatsapp ? `<button type="button" class="ad-customer-btn" data-customer-action="otp" title="Open a WhatsApp message" aria-label="${safeHtml(I18nEngine.t('Send OTP via WhatsApp'))}">${label('Send OTP')}</button>` : ''}</div>
        <p class="ad-customer-otp-status" role="status" hidden></p>
      </form>`;
    }

    function billedInvoices(invoices) {
      return invoices.filter((invoice) => !Number(invoice.is_held) && ['invoice', 'periodic_rental', 'credit_note'].includes(invoice.doc_type || 'invoice'));
    }

    function trend(invoices) {
      const dated = invoices.map((invoice) => ({ invoice, date: dateValue(invoice.created_at) })).filter((row) => row.date);
      const latest = dated.reduce((end, row) => !end || row.date > end ? row.date : end, null);
      if (!latest) return `<p class="ad-customer-empty" data-ad-i18n>No billed sales history.</p>`;
      const months = Array.from({ length: 6 }, (_, offset) => {
        const start = new Date(latest.getFullYear(), latest.getMonth() - 5 + offset, 1);
        const amount = dated.reduce((sum, row) => {
          if (row.date.getFullYear() !== start.getFullYear() || row.date.getMonth() !== start.getMonth()) return sum;
          const sign = row.invoice.doc_type === 'credit_note' ? -1 : 1;
          return sum + sign * (Number(row.invoice.grand_total) - Number(row.invoice.tax_amount || 0));
        }, 0);
        return { label: monthFormat.format(start), amount };
      });
      const amounts = months.map((month) => month.amount);
      const min = Math.min(0, ...amounts);
      const max = Math.max(0, ...amounts);
      const coordinates = months.map((month, i) => `${8 + i * 56},${65 - ((month.amount - min) / (max - min || 1)) * 55}`);
      const line = coordinates.join(' ');
      return `<figure class="ad-customer-trend"><figcaption data-ad-i18n>Monthly Sales (before GST)</figcaption>
        <svg viewBox="0 0 296 73" role="img" aria-label="${months.map((month) => `${safeHtml(month.label)} ${safeHtml(formats.money(month.amount))}`).join(', ')}">
          <path d="M8 67 L${line.replaceAll(' ', ' L')} L288 67 Z" class="ad-customer-trend-area"/>
          <polyline points="${line}" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linejoin="round"/>
          ${coordinates.map((coord) => { const [x, y] = coord.split(','); return `<circle cx="${x}" cy="${y}" r="3.3"/>`; }).join('')}
        </svg><div class="ad-customer-trend-labels" aria-hidden="true">${months.map((month) => `<span>${safeHtml(month.label)}</span>`).join('')}</div>
      </figure>`;
    }

    function render(res) {
      const customer = res.customer;
      const addresses = res.addresses || [];
      const appliances = res.appliances || [];
      const jobs = res.complaints || [];
      const invoices = billedInvoices(res.invoices || []);
      const parts = res.parts_used || [];
      const amcs = res.amcs || [];
      const installments = res.installments || [];
      const financial = res.financial_summary || {};
      const paid = installments.filter((row) => row.status === 'Paid').length;
      const hasMargin = Number.isFinite(financial.sales_after_parts);
      const marginTone = hasMargin && financial.sales_after_parts < 0 ? 'is-amber' : 'is-green';
      const digits = String(customer.mobile || '').replace(/\D/g, '');
      whatsapp = /^[1-9]\d{9}$/.test(digits) ? `91${digits}` : (/^[1-9]\d{10,14}$/.test(digits) ? digits : '');
      selectedCustomer = customer;
      currentJobs = jobs;
      name.textContent = ` — ${customer.full_name || ''} (${customer.customer_code || ''})`;
      if (Array.isArray(window.AD_CUSTOMER_ADDRESSES)) {
        window.AD_CUSTOMER_ADDRESSES = window.AD_CUSTOMER_ADDRESSES.filter((x) => Number(x.customerId) !== Number(customer.id)).concat(
          addresses.map((ad) => ({
            id: Number(ad.id), customerId: Number(ad.customer_id), label: ad.label || 'Home',
            addressLine: ad.address_line || '', country: ad.country || 'India', stateName: ad.state_name || 'Gujarat',
            city: ad.city || 'Vadodara', area: ad.area || '', pincode: ad.pincode || '',
            lat: ad.lat ? Number(ad.lat) : null, lng: ad.lng ? Number(ad.lng) : null, isDefault: !!Number(ad.is_default)
          }))
        );
      }

      const controls = {
        jobs: canManage ? button('jobs', 'Add Job / Ticket') : '',
        appliance: canManage ? button('appliance', 'Register Appliance') : '',
        editCustomer: canManage ? `<button type="button" class="ad-erp-action" data-customer-action="edit_customer"><i class="fa-solid fa-user-pen" aria-hidden="true"></i><span>${label('Edit Customer')}</span></button>` : '',
        cred: canManage ? `<button type="button" class="ad-erp-action" data-customer-action="credentials"><i class="fa-solid fa-key" aria-hidden="true"></i><span>${label('ID / Password')}</span></button>` : '',
        sendCred: canSendCred ? `<button type="button" class="ad-erp-action" data-customer-action="send_credentials"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i><span>${label('Send ID & Password')}</span></button>` : '',
        customer: canManage ? button('customer', 'Add Customer', true) : ''
      };
      actions.innerHTML = controls.jobs + controls.appliance + controls.editCustomer + controls.cred + controls.sendCred + controls.customer;

      const profitLabel = hasMargin ? 'Sales After Parts' : 'Invoiced Sales';
      const profitValue = formats.money(hasMargin ? financial.sales_after_parts : financial.total_purchases);
      const profitNote = financial.margin_pct == null || !hasMargin
        ? label('From issued invoices')
        : valuePill(`${financial.margin_pct}%`, 'After Parts', marginTone);
      const highlights = [
        { icon: 'cart-shopping', title: label('Total Purchases'), value: formats.money(financial.total_purchases), note: `${appliances.length} ${label(appliances.length === 1 ? 'Unit' : 'Units')} · ${invoices.length} ${label(invoices.length === 1 ? 'Bill' : 'Bills')}` },
        { icon: 'cubes', title: label('Parts Consumed'), value: formats.money(financial.parts_total), note: `${financial.parts_cost == null ? '' : `${label('Cost')}: ${formats.money(financial.parts_cost)} · `}${parts.length} ${label(parts.length === 1 ? 'Part' : 'Parts')}`, tone: 'is-amber' },
        { icon: 'arrow-trend-up', title: label(profitLabel), value: profitValue, note: profitNote, tone: marginTone },
        { icon: 'file-lines', title: '', value: `${appliances.length} ${label(appliances.length === 1 ? 'Unit' : 'Units')} · ${jobs.length} ${label(jobs.length === 1 ? 'Job' : 'Jobs')}`, note: installments.length ? valuePill(`EMI ${paid}/${installments.length}`, 'Paid') : label('No installment plan') }
      ];

      const invoiceTable = table(['Invoice No.', 'Date', 'Amount', 'GST', 'Status'], invoices.map((invoice) => [
        `<strong>${formats.value(invoice.invoice_no)}</strong>`, dateLabel(invoice.created_at), formats.money(invoice.grand_total),
        Number(invoice.is_gst) ? `${Number(invoice.gst_rate) || 0}%` : '—',
        pill(invoice.payment_status || 'Unpaid', invoice.payment_status === 'Paid' ? 'is-green' : 'is-amber')
      ]), 'No invoices issued yet.');
      const partsTable = table(['Part / Item', 'Qty Used', 'Amount'], parts.map((part) => [
        formats.value(part.part_name || `#${part.item_id}`), Number(part.qty) || 0, formats.money(Number(part.unit_price) * Number(part.qty))
      ]), 'No approved parts usage.');
      const amcRows = list(amcs, (plan) => {
        const active = String(plan.status).toLowerCase() === 'active' && isCurrent(plan.end_date);
        return `<div class="ad-customer-agreement">${icon('shield-halved')}<div><strong>${formats.value(plan.plan_name)}</strong><small>${label('Until')} ${dateLabel(plan.end_date)}</small></div>${active ? pill('Active', 'is-green') : pill(isCurrent(plan.end_date) ? plan.status : 'Expired', 'is-amber')}</div>`;
      }, 'No AMC recorded.');
      const nextInstallment = installments.find((row) => row.status !== 'Paid');
      const emi = installments.length ? `<div class="ad-customer-agreement">${icon('receipt')}<div><strong data-ad-i18n>EMI Plan</strong><small>${paid}/${installments.length} ${label('Paid')}</small></div>${nextInstallment ? pill(formats.money(nextInstallment.amount), 'is-amber') : pill('Paid', 'is-green')}</div>` : '';

      const bottomComplaintsTable = table(
        ['Ticket No.', 'Area / Zone', 'Issue / Problem', 'Priority', 'Date', '6-Digit OTP', 'Status'],
        jobs.map((job) => {
          const [stLabel, stTone] = jobStatus(job);
          let jcf = {};
          try { jcf = JSON.parse(job.custom_fields_json || '{}') || {}; } catch (e) {}
          const jArea = job.area || jcf.area || customer.area || '—';
          const shortTkt = String(job.ticket_no || '').replace(/^TKT-20(\d{2})-/, 'TKT-$1-');
          const cleanTxt = (v) => String(v || '').replace(/\b(zero\s+reload\s+assign(?:ment)?\s+test|q\d+\s+reload\s+assign(?:ment)?\s+test|reload\s+assign(?:ment)?\s+test)\b/gi, '').replace(/\s{2,}/g, ' ').trim();
          return [
            `<strong>${formats.value(shortTkt)}</strong>`,
            pill(jArea),
            `<strong>${formats.value(cleanTxt(job.problem_category) || 'Service')}</strong><br><small>${formats.value(cleanTxt(job.problem_description))}</small>`,
            formats.value(job.priority || 'Medium'),
            dateLabel(job.created_at),
            job.completion_otp ? `<strong>${formats.value(job.completion_otp)}</strong>` : '—',
            pill(stLabel, stTone)
          ];
        }),
        'No complaints registered for this customer yet.'
      );

      const activityRows = list(
        [...jobs.map((j) => ({ kind: 'Ticket', dt: j.created_at, text: `${j.ticket_no} · ${j.problem_category} (${j.status})` })),
         ...invoices.map((i) => ({ kind: 'Invoice', dt: i.created_at, text: `${i.invoice_no} · ${formats.money(i.grand_total)} (${i.payment_status})` }))],
        (ev) => `<div class="ad-customer-agreement">${icon(ev.kind === 'Invoice' ? 'file-invoice' : 'ticket')}<div><strong>${formats.value(ev.text)}</strong><small>${dateLabel(ev.dt)}</small></div>${pill(ev.kind)}</div>`,
        'No activity logged yet.'
      );

      const subTabsNav = `<nav class="ad-customer-subtabs" aria-label="${label('Customer 360 Sections')}">
        ${[
          ['all', 'Customer 360'],
          ['jobs', 'Purchases & Jobs'],
          ['amc', 'AMC & EMI'],
          ['billing', 'Billing & GST'],
          ['parts', 'Parts & Stock'],
          ['activity', 'Activity & Notes']
        ].map(([k, t]) => `<button type="button" class="ad-customer-subtab${activeSubTab === k ? ' active' : ''}" data-c360-subtab="${k}">${label(t)}</button>`).join('')}
      </nav>`;

      const fullOverviewHtml = `<div class="ad-customer-middle">
          ${panelCard('Customer 360', 'Profile, contact details and credit', profileDetails(customer, appliances[0], res.loyalty_points, addresses), { code: customer.customer_code })}
          ${panelCard('Registered Appliances & Warranty', 'Appliance records and coverage', list(appliances, applianceCard, 'No appliances registered yet.', 'ad-customer-appliances-list'), { count: appliances.length, action: canManage ? button('appliance', 'Register Appliance', true) : '' })}
          ${panelCard('Service Jobs & Tickets', 'Service history and completion verification', list(jobs, jobCard, 'No service jobs yet.') + otpFields(), { action: canManage ? button('jobs', 'New Job', true) : '' })}
        </div>
        <div class="ad-customer-lower">
          ${panelCard('GST Billing & Invoices', 'Invoices, tax and payment status', invoiceTable, { icon: 'file-invoice', action: canInvoice ? button('invoice', 'New Invoice') : '' })}
          ${panelCard('Spare Parts Used', 'Approved parts used for this customer', partsTable + (parts.length ? `<div class="ad-customer-parts-total">${label('Parts Amount')} <strong>${formats.money(financial.parts_total)}</strong></div>` : ''), { icon: 'box', action: document.getElementById('erpTab_inventory') ? button('stock', 'View Stock') : '' })}
          ${panelCard('AMC & EMI Status', 'Service contracts and installment plans', amcRows + emi, { icon: 'calendar-days' })}
          ${panelCard('Performance / Profit', '', `<div class="ad-customer-profit ${marginTone}"><strong>${profitValue}</strong>${hasMargin ? profitNote : ''}</div><p class="ad-customer-profit-caption">${label(profitLabel)}</p>${trend(invoices)}`, { icon: 'chart-column' })}
        </div>
        <div class="ad-customer-bottom-complaints" id="adCust360BottomComplaints">
          ${panelCard('Customer Complaints & Service History', 'Complete list of complaints, service area & 6-digit OTP verification', bottomComplaintsTable, { count: jobs.length, icon: 'ticket', action: canManage ? button('jobs', 'Add Job / Ticket', true) : '' })}
        </div>`;

      const singleTabBody = {
        jobs: `<div class="ad-customer-middle" style="grid-template-columns:1fr 1.4fr;">
            ${panelCard('Registered Appliances & Warranty', 'Appliance records and uploaded photos', list(appliances, applianceCard, 'No appliances registered yet.', 'ad-customer-appliances-list'), { count: appliances.length, action: canManage ? button('appliance', 'Register Appliance', true) : '' })}
            ${panelCard('All Customer Complaints & 6-Digit OTP', 'Service jobs with dedicated Area column', bottomComplaintsTable + otpFields(), { count: jobs.length, icon: 'ticket', action: canManage ? button('jobs', 'New Job', true) : '' })}
          </div>`,
        amc: panelCard('AMC Contracts & EMI Installments', 'Service agreements and payment schedules', amcRows + emi, { icon: 'calendar-days' }),
        billing: panelCard('GST Billing & Invoices', 'Complete invoice ledger for this customer', invoiceTable, { icon: 'file-invoice', action: canInvoice ? button('invoice', 'New Invoice', true) : '' }),
        parts: panelCard('Spare Parts Used', 'Approved parts consumed across complaints', partsTable + (parts.length ? `<div class="ad-customer-parts-total">${label('Parts Amount')} <strong>${formats.money(financial.parts_total)}</strong></div>` : ''), { icon: 'box', action: document.getElementById('erpTab_inventory') ? button('stock', 'View Stock') : '' }),
        activity: panelCard('Recent Activity & Service Timeline', 'Complaints, visits, and invoices', activityRows, { icon: 'file-lines' })
      };

      body.innerHTML = `<div class="ad-customer-kpis">${highlights.map(kpi).join('')}</div>${subTabsNav}${singleTabBody[activeSubTab] || fullOverviewHtml}`;
      body.querySelectorAll('[data-c360-subtab]').forEach((btn) => {
        btn.addEventListener('click', () => {
          activeSubTab = btn.dataset.c360Subtab || 'all';
          render(res);
        });
      });
      SearchSelect.enhanceAll(panel);
      I18nEngine.applyDom(panel);
    }

    function openForm(action) {
      if (action === 'jobs' && erp.openJobsMode) {
        erp.openJobsMode('create', selectedCustomer ? selectedCustomer.id : null);
        return;
      }
      if (action === 'edit_customer' && selectedCustomer && erp.openEditCustomer) {
        erp.openEditCustomer(selectedCustomer.id);
        return;
      }
      if (action === 'credentials' && selectedCustomer && erp.openCustomerCredentials) {
        erp.openCustomerCredentials(selectedCustomer.id);
        return;
      }
      if ((action === 'appliance' || action === 'customer') && erp.openCrmMode) {
        erp.openCrmMode(action, action === 'appliance' && selectedCustomer ? selectedCustomer.id : null);
        return;
      }
      const jobsTab = document.getElementById('erpTab_jobs') ? 'jobs' : 'crm';
      const routes = {
        jobs: [jobsTab, 'book_complaint'], appliance: ['crm', 'add_appliance'], customer: ['crm', 'save_customer'],
        invoice: ['billing', 'create_invoice'], stock: ['inventory', '']
      };
      const route = routes[action];
      if (!route) return;
      const [tab, operation] = route;
      const target = document.getElementById(`erpTab_${tab}`);
      if (!target) return;
      const form = operation && target.querySelector(`form[onsubmit*="'${operation}'"]`);
      erp.switchTab(tab, document.querySelector(`.ad-portal-rail [data-erp-tab="${tab}"]`));
      const picker = form && form.elements.namedItem('customer_id');
      if (picker && selectedCustomer && Array.from(picker.options).some((opt) => opt.value === String(selectedCustomer.id))) {
        picker.value = String(selectedCustomer.id);
        picker.dispatchEvent(new Event('change', { bubbles: true }));
      }
      (form || target).scrollIntoView({ block: 'start' });
      const field = form && form.querySelector('input:not([type="hidden"]), button.ad-combo-trigger');
      if (field) field.focus({ preventScroll: true });
    }

    erp.switchTab = function (tabId, buttonElement) {
      if (tabId !== 'customer_profile') {
        requestId++;
        source = null;
        if (panel.classList.contains('active') && crumb) crumb.removeAttribute('data-i18n-orig');
      }
      return switchTab(tabId, buttonElement);
    };

    erp.openCustomer360 = async function (customerId) {
      if (!Number.isInteger(Number(customerId)) || Number(customerId) < 1) return;
      activeSubTab = 'all';
      const request = ++requestId;
      const active = document.querySelector('.ad-suite-content .ad-erp-panel.active');
      if (!panel.classList.contains('active') && active) {
        source = { tabId: active.id.replace(/^erpTab_/, ''), control: document.activeElement };
      }
      const drop = document.getElementById('adTopSearchDrop');
      if (drop) drop.classList.remove('open');
      const crmButton = document.querySelector('.ad-portal-rail [data-erp-tab="crm"]');
      switchTab('customer_profile', crmButton);
      if (crumb) {
        crumb.removeAttribute('data-i18n-orig');
        crumb.textContent = 'Customer 360';
      }
      name.textContent = '';
      actions.replaceChildren();
      body.innerHTML = `<p class="ad-customer-empty" role="status">${label('Loading customer profile…')}</p>`;
      I18nEngine.applyDom(panel);
      heading.focus({ preventScroll: true });
      window.scrollTo(0, 0);
      const result = await erp.callNoReload('get_customer_360', { customer_id: customerId });
      if (requestId !== request || !panel.classList.contains('active')) return;
      if (result && result.customer) {
        render(result);
      } else {
        body.innerHTML = `<p class="ad-customer-empty" role="alert">${label('Could not load this customer profile.')}</p>`;
        I18nEngine.applyDom(panel);
      }
    };

    erp.closeCustomer360 = function () {
      if (!panel.classList.contains('active')) return;
      const tabId = source?.tabId || (document.getElementById('erpTab_crm') ? 'crm' : 'overview');
      const buttonElement = document.querySelector(`.ad-portal-rail [data-erp-tab="${tabId}"]`);
      const restore = source?.control;
      if (crumb) crumb.removeAttribute('data-i18n-orig');
      erp.switchTab(tabId, buttonElement);
      if (restore?.isConnected && restore.getClientRects().length) restore.focus();
      else if (buttonElement) buttonElement.focus();
    };

    panel.addEventListener('click', async (event) => {
      const editAppId = event.target.closest('[data-c360-edit-app]')?.dataset.c360EditApp;
      if (editAppId && erp.openEditAppliance) {
        erp._c360ReturnId = selectedCustomer ? Number(selectedCustomer.id) : 0;
        erp.openEditAppliance(editAppId);
        return;
      }
      const toggleAppId = event.target.closest('[data-c360-toggle-app]')?.dataset.c360ToggleApp;
      if (toggleAppId && erp.toggleApplianceStatus) {
        await erp.toggleApplianceStatus(toggleAppId);
        if (selectedCustomer) {
          const fresh = await erp.callNoReload('get_customer_360', { customer_id: selectedCustomer.id });
          if (fresh && fresh.customer && panel.classList.contains('active')) render(fresh);
        }
        return;
      }
      const sendChannel = event.target.closest('[data-send-cred-channel]')?.dataset.sendCredChannel;
      if (sendChannel && selectedCustomer) {
        const res = await erp.callNoReload('send_customer_credentials', { customer_id: selectedCustomer.id, channel: sendChannel, portal_role: panel.dataset.portalRole || '' });
        const outBox = document.getElementById('adCust360CredResult');
        if (res && res.credentials && outBox) {
          const cr = res.credentials;
          const pill = document.querySelector('#adCust360SendCredWrap .ad-customer-pill');
          if (pill && cr.username) pill.textContent = 'ID: ' + cr.username;
          outBox.hidden = false;
          outBox.innerHTML = `<div><strong>ID:</strong> <code>${safeHtml(cr.username)}</code> &middot; <strong>Pass:</strong> <code>${safeHtml(cr.password)}</code></div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;">
              <button type="button" class="cat-chip" id="adCust360CopyCredBtn">Copy</button>
              ${cr.whatsapp_url && sendChannel === 'whatsapp' ? `<a class="cat-chip active" target="_blank" rel="noopener noreferrer" href="${safeHtml(cr.whatsapp_url)}">Open WhatsApp ↗</a>` : ''}
              ${cr.sms_url && sendChannel === 'sms' ? `<a class="cat-chip active" href="${safeHtml(cr.sms_url)}">Open SMS App ↗</a>` : ''}
              ${cr.mailto_url && sendChannel === 'email' ? `<a class="cat-chip active" href="${safeHtml(cr.mailto_url)}">Open Email ↗</a>` : ''}
            </div>`;
          const cBtn = document.getElementById('adCust360CopyCredBtn');
          if (cBtn) cBtn.addEventListener('click', () => window.ADUniverseUI && ADUniverseUI.copyText(cr.whatsapp_text || ''));
          if (sendChannel === 'whatsapp' && cr.whatsapp_url) {
            window.open(cr.whatsapp_url, '_blank', 'noopener,noreferrer');
          }
        }
        return;
      }
      const action = event.target.closest('[data-customer-action]')?.dataset.customerAction;
      if (!action) return;
      if (action === 'appliance') {
        erp._c360ReturnId = selectedCustomer ? Number(selectedCustomer.id) : 0;
      }
      if (action === 'send_credentials' && selectedCustomer) {
        const res = await erp.callNoReload('send_customer_credentials', { customer_id: selectedCustomer.id, channel: 'whatsapp', portal_role: panel.dataset.portalRole || '' });
        if (res && res.credentials && res.credentials.whatsapp_url) {
          window.open(res.credentials.whatsapp_url, '_blank', 'noopener,noreferrer');
        }
        return;
      }
      if (action === 'otp') {
        const form = document.getElementById('adCustomerOtpForm');
        const job = currentJobs.find((item) => Number(item.id) === Number(form?.elements.namedItem('complaint_id').value));
        if (canManage && whatsapp && job && otpEligible(job)) {
          const message = `Your AD Universe service completion OTP for ticket ${job.ticket_no} is ${job.completion_otp}. Share this code only once the work is complete.`;
          window.open(`https://wa.me/${whatsapp}?text=${encodeURIComponent(message)}`, '_blank', 'noopener,noreferrer');
        }
      } else {
        openForm(action);
      }
    });

    panel.addEventListener('submit', async (event) => {
      const form = event.target;
      if (form.id !== 'adCustomerOtpForm') return;
      event.preventDefault();
      const status = form.querySelector('.ad-customer-otp-status');
      const submit = form.querySelector('button[type="submit"]');
      const complaintId = Number(form.elements.namedItem('complaint_id').value);
      const otp = form.elements.namedItem('otp').value;
      if (!canManage || !currentJobs.some((job) => Number(job.id) === complaintId && otpEligible(job)) || !/^\d{6}$/.test(otp)) return;
      const currentRequest = requestId;
      submit.disabled = true;
      const result = await erp.callNoReload('update_complaint', { complaint_id: complaintId, status: 'OTP Verified', otp });
      if (currentRequest !== requestId || !form.isConnected) return;
      if (result && selectedCustomer) {
        erp.openCustomer360(Number(selectedCustomer.id));
      } else {
        submit.disabled = false;
        status.hidden = false;
        status.textContent = I18nEngine.t('OTP could not be verified. Check the code and try again.');
      }
    });

    panel.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !event.target.closest('.ad-combo, details[open]')) erp.closeCustomer360();
    });
  }

  window.ADUniverseTheme = ThemeEngine;
  window.ADUniverseI18n = I18nEngine;
  window.ADSearchSelect = SearchSelect;
  window.adFilterCustomerDir = filterCustomerDirectory;
  window.adGlobalTopSearch = globalTopSearch;
  window.adInitLocationCascades = initLocationCascades;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initRedesign);
  } else {
    initRedesign();
  }
})();
