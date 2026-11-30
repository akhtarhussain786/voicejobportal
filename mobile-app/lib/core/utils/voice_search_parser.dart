class VoiceSearchResult {
  final String? skill;
  final String? city;
  final String rawQuery;

  VoiceSearchResult({
    this.skill,
    this.city,
    required this.rawQuery,
  });

  bool get hasFilters => skill != null || city != null;
}

class VoiceSearchParser {
  // Bihar cities and their variations in Hindi & English
  static const Map<String, List<String>> _cityAliases = {
    'Patna': ['पटना', 'patna', 'दानापुर', 'danapur'],
    'Gaya': ['गया', 'gaya', 'बोधगया'],
    'Bhagalpur': ['भागलपुर', 'bhagalpur'],
    'Muzaffarpur': ['मुजफ्फरपुर', 'मुज़फ़्फ़रपुर', 'muzaffarpur'],
    'Purnia': ['पूर्णिया', 'purnia', 'पुर्णिया'],
    'Darbhanga': ['दरभंगा', 'darbhanga'],
    'Bihar Sharif': ['बिहार शरीफ', 'नालंदा', 'bihar sharif'],
    'Arrah': ['आरा', 'arrah', 'भोजपुर', 'bhojpur'],
    'Begusarai': ['बेगूसराय', 'begusarai'],
    'Katihar': ['कटिहार', 'katihar'],
    'Munger': ['मुंगेर', 'munger'],
    'Chhapra': ['छपरा', 'chhapra', 'सारण', 'saran'],
    'Hajipur': ['हाजीपुर', 'hajipur', 'वैशाली', 'vaishali'],
    'Samastipur': ['समस्तीपुर', 'samastipur'],
    'Bettiah': ['बेतिया', 'bettiah', 'पश्चिम चंपारण'],
    'Motihari': ['मोतिहारी', 'motihari', 'पूर्वी चंपारण'],
    'Siwan': ['सीवान', 'siwan'],
  };

  // Trade skills and their verbal Hindi variations
  static const Map<String, List<String>> _skillAliases = {
    'driver': ['ड्राइवर', 'चालक', 'गाड़ी', 'कार', 'ट्रक', 'ऑटो', 'ड्राइविंग', 'driver'],
    'welder': ['वेल्डर', 'वेल्डिंग', 'welder', 'welding'],
    'cook': ['रसोइया', 'कुक', 'खाना', 'बावर्ची', 'होटल', 'शेफ', 'cook'],
    'mason': ['मिस्त्री', 'राजमिस्त्री', 'मेसन', 'दीवार', 'mason'],
    'electrician': ['इलेक्ट्रीशियन', 'बिजली', 'वायरिंग', 'इलेक्ट्रिक', 'electrician'],
    'guard': ['गार्ड', 'सिक्योरिटी', 'चौकीदार', 'सुरक्षा', 'security', 'guard'],
    'plumber': ['प्लंबर', 'नल', 'पाइप', 'plumber'],
    'carpenter': ['कारपेंटर', 'बढ़ई', 'लकड़ी', 'carpenter'],
    'painter': ['पेंटर', 'रंगाई', 'पुताई', 'कलर', 'painter'],
    'tailor': ['दर्जी', 'टेलर', 'सिलाई', 'tailor'],
    'mechanic': ['मैकेनिक', 'मिस्त्री', 'रिपेयर', 'गैरेज', 'mechanic'],
    'delivery-boy': ['डिलीवरी', 'डिलिवरी', 'डिलीवरी बॉय', 'पार्सल', 'delivery'],
    'cleaner': ['सफाई', 'क्लीनर', 'झाड़ू', 'हाउसकीपिंग', 'cleaner'],
    'helper': ['हेल्पर', 'मजदूर', 'मज़दूर', 'सहायक', 'लेबर', 'helper'],
  };

  /// Parses natural Hindi voice queries like:
  /// "पटना में ड्राइवर का काम चाहिए" -> skill: driver, city: Patna
  /// "गया में सुरक्षा गार्ड की नौकरी" -> skill: guard, city: Gaya
  static VoiceSearchResult parse(String query) {
    final lower = query.trim().toLowerCase();
    String? matchedCity;
    String? matchedSkill;

    // 1. Identify City
    for (final entry in _cityAliases.entries) {
      for (final alias in entry.value) {
        if (lower.contains(alias.toLowerCase())) {
          matchedCity = entry.key;
          break;
        }
      }
      if (matchedCity != null) break;
    }

    // 2. Identify Trade Skill
    for (final entry in _skillAliases.entries) {
      for (final alias in entry.value) {
        if (lower.contains(alias.toLowerCase())) {
          matchedSkill = entry.key;
          break;
        }
      }
      if (matchedSkill != null) break;
    }

    return VoiceSearchResult(
      skill: matchedSkill,
      city: matchedCity,
      rawQuery: query,
    );
  }
}
