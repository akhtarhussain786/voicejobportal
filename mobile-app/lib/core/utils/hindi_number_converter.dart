class HindiNumberConverter {
  // Mapping of Devanagari numerals to ASCII digits
  static const Map<String, String> _devanagariDigits = {
    '०': '0',
    '१': '1',
    '२': '2',
    '३': '3',
    '४': '4',
    '५': '5',
    '६': '6',
    '७': '7',
    '८': '8',
    '९': '9',
  };

  // Mapping of single Hindi digit names
  static const Map<String, String> _singleDigitWords = {
    'शून्य': '0',
    'जीरो': '0',
    'एक': '1',
    'दो': '2',
    'तीन': '3',
    'चार': '4',
    'पांच': '5',
    'पाँच': '5',
    'छह': '6',
    'छः': '6',
    'सात': '7',
    'आठ': '8',
    'नौ': '9',
  };

  // Mapping of common Hindi numbers 1 to 100
  static const Map<String, int> _hindiNumbers = {
    'शून्य': 0,
    'जीरो': 0,
    'एक': 1,
    'दो': 2,
    'तीन': 3,
    'चार': 4,
    'पांच': 5,
    'पाँच': 5,
    'छह': 6,
    'छः': 6,
    'सात': 7,
    'आठ': 8,
    'नौ': 9,
    'दस': 10,
    'ग्यारह': 11,
    'बारह': 12,
    'तेरह': 13,
    'चौदह': 14,
    'पंद्रह': 15,
    'सोलह': 16,
    'सत्रह': 17,
    'अठारह': 18,
    'उन्नीस': 19,
    'बीस': 20,
    'इक्कीस': 21,
    'बाईस': 22,
    'तेईस': 23,
    'चौबीस': 24,
    'पच्चीस': 25,
    'छब्बीस': 26,
    'सत्ताईस': 27,
    'अट्ठाईस': 28,
    'उनतीस': 29,
    'तीस': 30,
    'इकत्तीस': 31,
    'बत्तीस': 32,
    'पैंतीस': 35,
    'अड़तीस': 38,
    'चालीस': 40,
    'पैंतालीस': 45,
    'पचास': 50,
    'पचपन': 55,
    'साठ': 60,
    'पैंसठ': 65,
    'सत्तर': 70,
    'पिचहत्तर': 75,
    'अस्सी': 80,
    'पचासी': 85,
    'नब्बे': 90,
    'पंचानवे': 95,
    'सौ': 100,
  };

  /// Convert any Devanagari digits (०-९) in the text to ASCII digits (0-9)
  static String convertDevanagariDigits(String input) {
    String output = input;
    _devanagariDigits.forEach((deva, ascii) {
      output = output.replaceAll(deva, ascii);
    });
    return output;
  }

  /// Extracts or converts a verbal Hindi number string to an integer
  /// e.g. "बीस हज़ार" -> 20000, "पच्चीस" -> 25, "18000" -> 18000
  static int? extractNumber(String spokenText) {
    if (spokenText.trim().isEmpty) return null;

    // 1. First replace Devanagari numerals
    String normalized = convertDevanagariDigits(spokenText.trim().toLowerCase());

    // 2. Direct regex for standalone ASCII digits
    final digitMatch = RegExp(r'\d+').allMatches(normalized);
    if (digitMatch.isNotEmpty) {
      // Check for large word multipliers e.g. "20 हज़ार"
      int baseVal = int.tryParse(digitMatch.first.group(0)!) ?? 0;
      if (normalized.contains('हज़ार') || normalized.contains('हजार')) {
        return baseVal * 1000;
      }
      if (normalized.contains('लाख')) {
        return baseVal * 100000;
      }
      return baseVal;
    }

    // 3. Spoken word combinations: e.g. "बीस हज़ार" or "पंद्रह सौ"
    int total = 0;
    List<String> words = normalized.split(RegExp(r'\s+'));

    for (int i = 0; i < words.length; i++) {
      String word = words[i];

      if (word == 'हज़ार' || word == 'हजार') {
        if (total == 0) total = 1000;
        else total *= 1000;
      } else if (word == 'लाख') {
        if (total == 0) total = 100000;
        else total *= 100000;
      } else if (word == 'सौ') {
        if (total == 0) total = 100;
        else total *= 100;
      } else if (_hindiNumbers.containsKey(word)) {
        total += _hindiNumbers[word]!;
      }
    }

    return total > 0 ? total : null;
  }

  /// Extracts experience years with fraction support
  /// e.g. "साढ़े चार साल" -> 4.5, "डेढ़ साल" -> 1.5, "दो साल" -> 2.0
  static double? extractExperience(String spokenText) {
    String normalized = convertDevanagariDigits(spokenText.trim().toLowerCase());

    if (normalized.contains('डेढ़')) return 1.5;
    if (normalized.contains('ढाई')) return 2.5;

    double bonus = 0.0;
    if (normalized.contains('साढ़े') || normalized.contains('साडे')) {
      bonus = 0.5;
    }

    // Match numbers
    final match = RegExp(r'\d+(\.\d+)?').firstMatch(normalized);
    if (match != null) {
      return (double.tryParse(match.group(0)!) ?? 0.0) + bonus;
    }

    // Match word
    int? val = extractNumber(normalized);
    if (val != null) {
      return val.toDouble() + bonus;
    }

    return bonus > 0 ? bonus : null;
  }

  /// Extracts 10-digit mobile number from spoken string
  /// Handles both continuous digits and digit-by-digit verbal speech:
  /// e.g. "नौ आठ सात छह पाँच चार तीन दो एक शून्य" -> "9876543210"
  static String? extractMobile(String spokenText) {
    String normalized = convertDevanagariDigits(spokenText.trim().toLowerCase());

    // Replace words with digits
    _singleDigitWords.forEach((word, digit) {
      normalized = normalized.replaceAll(word, digit);
    });

    // Strip all non-digits
    String digitsOnly = normalized.replaceAll(RegExp(r'\D'), '');

    if (digitsOnly.length >= 10) {
      // Find 10-digit block starting with 6, 7, 8, or 9
      final match = RegExp(r'[6-9]\d{9}').firstMatch(digitsOnly);
      if (match != null) {
        return match.group(0);
      }
      return digitsOnly.substring(digitsOnly.length - 10);
    }

    return null;
  }

  /// Checks if answer represents "Yes" in Hindi or English
  static bool isAffirmative(String input) {
    final lower = input.trim().toLowerCase();
    return lower.contains('हाँ') ||
        lower.contains('हां') ||
        lower.contains('हॉ') ||
        lower.contains('yes') ||
        lower.contains('sahi') ||
        lower.contains('सही') ||
        lower.contains('theek') ||
        lower.contains('ठीक') ||
        lower.contains('ji haan') ||
        lower.contains('जी हाँ');
  }

  /// Checks if answer represents "No" in Hindi or English
  static bool isNegative(String input) {
    final lower = input.trim().toLowerCase();
    return lower.contains('नहीं') ||
        lower.contains('नही') ||
        lower.contains('ना') ||
        lower.contains('no') ||
        lower.contains('galat') ||
        lower.contains('गलत');
  }
}
