class AppStrings {
  // App General
  static const String appName = 'रोज़गार वाणी';
  static const String appTagline = 'आवाज़ से पाएँ मनपसंद काम';
  static const String appNameEn = 'Rozgar Vaani';
  static const String appTaglineEn = 'Find your desired job with voice';

  // Voice Onboarding Questions (Hindi default)
  static const String onboardingWelcome =
      'नमस्ते! रोज़गार वाणी में आपका स्वागत है। चलिए, बोलकर आपका प्रोफाइल बनाते हैं।';

  static const List<Map<String, dynamic>> onboardingQuestions = [
    {
      'id': 'name',
      'labelHi': 'आपका नाम',
      'labelEn': 'Your Name',
      'questionHi': 'आपका शुभ नाम क्या है?',
      'questionEn': 'What is your full name?',
      'inputType': 'text',
      'hintHi': 'जैसे: अमित कुमार',
    },
    {
      'id': 'age',
      'labelHi': 'आपकी उम्र',
      'labelEn': 'Your Age',
      'questionHi': 'आपकी उम्र कितने साल है?',
      'questionEn': 'How old are you?',
      'inputType': 'number',
      'hintHi': 'जैसे: 28 साल',
    },
    {
      'id': 'gender',
      'labelHi': 'लिंग',
      'labelEn': 'Gender',
      'questionHi': 'आपका लिंग क्या है - पुरुष, महिला, या अन्य?',
      'questionEn': 'What is your gender - male, female, or other?',
      'inputType': 'select',
      'options': ['पुरुष', 'महिला', 'अन्य'],
      'hintHi': 'पुरुष / महिला',
    },
    {
      'id': 'mobile',
      'labelHi': 'मोबाइल नंबर',
      'labelEn': 'Mobile Number',
      'questionHi': 'आपका 10 अंकों का मोबाइल नंबर क्या है?',
      'questionEn': 'What is your 10-digit mobile number?',
      'inputType': 'phone',
      'hintHi': 'जैसे: 9876543210',
    },
    {
      'id': 'city',
      'labelHi': 'शहर या गाँव',
      'labelEn': 'City or Village',
      'questionHi': 'आप किस शहर या गाँव में रहते हैं?',
      'questionEn': 'Which city or village do you live in?',
      'inputType': 'text',
      'hintHi': 'जैसे: पटना, गया, दानापुर',
    },
    {
      'id': 'district',
      'labelHi': 'ज़िला',
      'labelEn': 'District',
      'questionHi': 'आपका ज़िला कौन सा है?',
      'questionEn': 'What is your district?',
      'inputType': 'text',
      'hintHi': 'जैसे: पटना, मुज़फ़्फ़रपुर',
    },
    {
      'id': 'skill',
      'labelHi': 'काम / हुनर',
      'labelEn': 'Work Skill / Trade',
      'questionHi':
          'आप कौन सा काम करते हैं? जैसे ड्राइवर, वेल्डर, रसोइया, मिस्त्री, इलेक्ट्रीशियन, गार्ड, या प्लंबर?',
      'questionEn':
          'What is your work skill? E.g., Driver, Welder, Cook, Mason, Electrician, Guard, Plumber?',
      'inputType': 'text',
      'hintHi': 'जैसे: ड्राइवर, रसोइया, इलेक्ट्रीशियन',
    },
    {
      'id': 'experience_years',
      'labelHi': 'अनुभव (साल)',
      'labelEn': 'Experience (Years)',
      'questionHi': 'आपको इस काम का कितने साल का अनुभव है?',
      'questionEn': 'How many years of work experience do you have?',
      'inputType': 'number',
      'hintHi': 'जैसे: 3 साल या 4.5 साल',
    },
    {
      'id': 'prev_employer',
      'labelHi': 'पिछला काम / कंपनी',
      'labelEn': 'Previous Employer',
      'questionHi': 'आपने पहले कहाँ काम किया था?',
      'questionEn': 'Where did you work previously?',
      'inputType': 'text',
      'hintHi': 'जैसे: पटना कैब या ठेकेदार शर्मा जी',
    },
    {
      'id': 'expected_salary',
      'labelHi': 'इच्छित वेतन',
      'labelEn': 'Expected Salary',
      'questionHi': 'आप महीने का कितना वेतन या तनख्वाह चाहते हैं?',
      'questionEn': 'What monthly salary are you expecting in rupees?',
      'inputType': 'number',
      'hintHi': 'जैसे: 18000 रुपये',
    },
    {
      'id': 'preferred_location',
      'labelHi': 'पसंदीदा जगह',
      'labelEn': 'Preferred Location',
      'questionHi': 'आप कहाँ काम करना चाहते हैं?',
      'questionEn': 'Where would you prefer to work?',
      'inputType': 'text',
      'hintHi': 'जैसे: पटना, हाजीपुर, या पूरे बिहार में',
    },
    {
      'id': 'availability',
      'labelHi': 'कब से शुरू कर सकते हैं',
      'labelEn': 'Availability',
      'questionHi':
          'आप कब से काम शुरू कर सकते हैं - तुरंत, 15 दिन में, या 1 महीने में?',
      'questionEn':
          'When can you join - immediately, in 15 days, or in 1 month?',
      'inputType': 'select',
      'options': ['तुरंत', '15 दिन', '1 महीना', 'लचीला'],
      'hintHi': 'तुरंत या 15 दिन',
    },
    {
      'id': 'education',
      'labelHi': 'पढ़ाई',
      'labelEn': 'Education',
      'questionHi':
          'आपकी पढ़ाई कहाँ तक हुई है - अनपढ़, 5वीं, 8वीं, 10वीं पास, 12वीं, या ITI?',
      'questionEn':
          'What is your education - Illiterate, 5th, 8th, 10th pass, 12th, or ITI?',
      'inputType': 'text',
      'hintHi': 'जैसे: 10वीं पास या 8वीं पास',
    },
    {
      'id': 'has_vehicle_tools',
      'labelHi': 'गाड़ी या औज़ार',
      'labelEn': 'Vehicle or Tools',
      'questionHi': 'क्या आपके पास अपनी गाड़ी, बाइक, या काम के औज़ार हैं?',
      'questionEn': 'Do you own a vehicle or personal work tools?',
      'inputType': 'text',
      'hintHi': 'जैसे: कॉमर्शियल लाइसेंस और स्मार्टफोन है',
    },
  ];

  // Voice Interaction Phrases
  static String confirmAnswerPrompt(String answer) =>
      'आपने कहा: $answer। क्या यह सही है? बोलिए हाँ या नहीं।';

  static const String voiceYes = 'हाँ';
  static const String voiceNo = 'नहीं';
  static const String notHeardRetry =
      'माफ़ कीजिये, आवाज़ समझ नहीं आई। कृपया दोबारा बोलिए।';
  static const String fallbackToText =
      'आवाज़ में दिक्कत आ रही है। आप नीचे लिखकर भी जवाब दे सकते हैं।';
  static const String listening = 'सुन रहे हैं... बोलिए';
  static const String tapToSpeak = 'बोलने के लिए माइक दबाएँ';
  static const String speaking = 'बोल रहा है...';

  // Navigation & Actions
  static const String home = 'मुख्य पृष्ठ';
  static const String applications = 'आवेदन';
  static const String profile = 'प्रोफाइल';
  static const String searchJobs = 'काम खोजें';
  static const String applyNow = 'आवेदन करें';
  static const String callEmployer = 'कॉल करें';
  static const String voiceSearchHint =
      'बोलकर खोजें (जैसे: "पटना में ड्राइवर की नौकरी")';

  // Status Badges
  static const String statusApplied = 'आवेदन भेजा गया';
  static const String statusShortlisted = 'शॉर्टलिस्ट हुआ';
  static const String statusHired = 'नौकरी मिल गई 🎉';
  static const String statusRejected = 'स्वीकार नहीं हुआ';
}
