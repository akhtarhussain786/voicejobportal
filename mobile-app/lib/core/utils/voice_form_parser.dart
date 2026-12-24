import 'hindi_number_converter.dart';
import 'voice_search_parser.dart';

class VoiceFormFields {
  final String? name;
  final String? mobile;
  final String? email;
  final String? address;
  final int? age;
  final String? skill;
  final double? experienceYears;
  final int? expectedSalary;
  final String? company;
  final String rawText;

  const VoiceFormFields({
    this.name,
    this.mobile,
    this.email,
    this.address,
    this.age,
    this.skill,
    this.experienceYears,
    this.expectedSalary,
    this.company,
    required this.rawText,
  });

  bool get hasAnyField =>
      name != null ||
      mobile != null ||
      email != null ||
      address != null ||
      age != null ||
      skill != null ||
      experienceYears != null ||
      expectedSalary != null ||
      company != null;
}

/// Intelligent multi-field extractor for Hindi, English, and Hinglish
/// conversational speech (in any field order).
class VoiceFormParser {
  static const Map<String, String> _englishDigitWords = {
    'zero': '0',
    'oh': '0',
    'one': '1',
    'two': '2',
    'three': '3',
    'four': '4',
    'five': '5',
    'six': '6',
    'seven': '7',
    'eight': '8',
    'nine': '9',
  };

  static const Map<String, String> _skillCanonicalMap = {
    'driver': 'Driver',
    'electrician': 'Electrician',
    'welder': 'Welder',
    'cook': 'Cook',
    'mason': 'Mason',
    'guard': 'Security Guard',
    'delivery-boy': 'Delivery Executive',
    'plumber': 'Plumber',
    'carpenter': 'Carpenter',
    'painter': 'Painter',
    'tailor': 'Tailor',
    'mechanic': 'Mechanic',
    'cleaner': 'Cleaner',
    'helper': 'Helper',
  };

  // Boundary lookahead used to stop capturing multi-word fields like name/address/company
  static const String _boundary =
      r'(?=\s*(?:,|and\b|aur\b|और\b|my\s+(?:mobile|phone|number|email|mail|address|city|age|skill|salary|experience|company)\b|i\s+(?:live|am\s+from|work)\b|mera\s+(?:naam|mobile|phone|number|email|pata|shahar|kaam|umr|vetan)\b|pata\b|mobile\b|phone\b|email\b|address\b|age\b|skill\b|मेरा\b|नाम\b|मोबाइल\b|फ़ोन\b|फोन\b|ईमेल\b|पता\b|शहर\b|उम्र\b|काम\b|हुनर\b|वेतन\b|सैलरी\b|अनुभव\b|कंपनी\b|$))';

  static VoiceFormFields parse(String rawInput) {
    final trimmed = rawInput.trim();
    if (trimmed.isEmpty) {
      return const VoiceFormFields(rawText: '');
    }

    final normalizedDigits = HindiNumberConverter.convertDevanagariDigits(trimmed);

    final email = _extractEmail(normalizedDigits);
    final mobile = _extractMobile(normalizedDigits);
    final age = _extractAge(normalizedDigits);
    final experienceYears = _extractExperience(normalizedDigits);
    final expectedSalary = _extractSalary(normalizedDigits);
    final company = _extractCompany(normalizedDigits);
    final name = _extractName(normalizedDigits);
    final address = _extractAddress(normalizedDigits);
    final skill = _extractSkill(normalizedDigits);

    return VoiceFormFields(
      name: name,
      mobile: mobile,
      email: email,
      address: address,
      age: age,
      skill: skill,
      experienceYears: experienceYears,
      expectedSalary: expectedSalary,
      company: company,
      rawText: trimmed,
    );
  }

  static String? _extractEmail(String text) {
    // Normalize spoken email words: "akhtar at gmail dot com" -> "akhtar@gmail.com"
    String s = text.toLowerCase();
    s = s.replaceAll(RegExp(r'\s+at\s+the\s+rate\s+'), '@');
    s = s.replaceAll(RegExp(r'\s+at\s+'), '@');
    s = s.replaceAll(RegExp(r'\s+dot\s+'), '.');
    s = s.replaceAll(RegExp(r'\s+underscore\s+'), '_');
    s = s.replaceAll(RegExp(r'\s*@\s*'), '@');
    s = s.replaceAll(RegExp(r'\s*\.\s*'), '.');

    final match = RegExp(
      r'[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}',
      caseSensitive: false,
    ).firstMatch(s);
    return match?.group(0);
  }

  static String? _extractMobile(String text) {
    // Replace spoken Hindi & English digit words so spaced/spoken numbers become digits
    String s = HindiNumberConverter.convertDevanagariDigits(text.toLowerCase());
    _englishDigitWords.forEach((word, digit) {
      s = s.replaceAll(RegExp('\\b$word\\b'), digit);
    });

    // Convert Hindi single-digit words
    const hindiDigits = {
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
    hindiDigits.forEach((word, digit) {
      s = s.replaceAll(word, digit);
    });

    // Collapse spaces/hyphens inside digit sequences: "98765 43210" -> "9876543210"
    final collapsed = s.replaceAllMapped(
      RegExp(r'(?:\+91[\s\-]*)?(\d[\d\s\-]{8,14}\d)'),
      (m) => m.group(0)!.replaceAll(RegExp(r'[\s\-+]'), ''),
    );

    // Prefer 10-digit Indian number starting 6-9
    final indianMatch = RegExp(r'(?:^|\D)(?:91)?([6-9]\d{9})(?:\D|$)')
        .firstMatch(collapsed);
    if (indianMatch != null) {
      return indianMatch.group(1);
    }

    // Fallback: any 10-digit sequence
    final anyTen = RegExp(r'(?:^|\D)(\d{10})(?:\D|$)').firstMatch(collapsed);
    return anyTen?.group(1);
  }

  static String? _extractName(String text) {
    final patterns = [
      RegExp(
        r'(?:my\s+name\s+is|i\s+am|this\s+is|name\s+is|name\s*:)\s+([a-zA-Z\u0900-\u097F\s.]{2,50}?)' +
            _boundary,
        caseSensitive: false,
      ),
      RegExp(
        r'(?:मेरा\s+नाम|नाम|mera\s+naam|naam)\s+([a-zA-Z\u0900-\u097F\s.]{2,50}?)(?:\s+(?:hai|हैं|है)\b|' +
            _boundary.substring(3),
        caseSensitive: false,
      ),
    ];

    for (final p in patterns) {
      final m = p.firstMatch(text);
      if (m != null) {
        final cleaned = _cleanTrailingFillers(m.group(1)!);
        // Avoid capturing "23 years old" if user said "I am 23 years old"
        if (cleaned.length >= 2 && !RegExp(r'^\d').hasMatch(cleaned)) {
          return _titleCaseIfAscii(cleaned);
        }
      }
    }
    return null;
  }

  // Address boundary allows ", Bihar" inside an address while still stopping at the next field
  static const String _addressBoundary =
      r'(?=\s*(?:(?:,\s*)?(?:and\b|aur\b|और\b)\s*(?:my|i|mera|मेरा)\b|(?:,\s*)?(?:my\s+)?(?:mobile|phone|number|email|mail|age|skill|salary|experience|company|name)\b|(?:,\s*)?i\s+(?:am|work)\b|(?:,\s*)?mera\s+(?:naam|mobile|phone|number|email|kaam|umr|vetan)\b|(?:,\s*)?(?:मेरा|नाम|मोबाइल|फ़ोन|फोन|ईमेल|उम्र|काम|हुनर|वेतन|सैलरी|अनुभव|कंपनी)\b|$))';

  static String? _extractAddress(String text) {
    final patterns = [
      RegExp(
        r'(?:my\s+address\s+is|address\s+is|address\s*:|i\s+live\s+in|live\s+in|i\s+am\s+from|my\s+city\s+is|city\s+is)\s+([a-zA-Z\u0900-\u097F0-9\s,.\-]{2,60}?)' +
            _addressBoundary,
        caseSensitive: false,
      ),
      RegExp(
        r'(?:मेरा\s+पता|पता|शहर|mera\s+pata|pata|shahar)\s+([a-zA-Z\u0900-\u097F0-9\s,.\-]{2,60}?)(?=\s+(?:hai|हैं|है)\b|\s*,|' +
            _addressBoundary.substring(3),
        caseSensitive: false,
      ),
      RegExp(
        r'(?:मैं|main)\s+([a-zA-Z\u0900-\u097F\s,.\-]{2,40}?)\s+(?:में\s+रहता|में\s+रहती|me\s+rehta|mein\s+rehta|se\s+hoon|से\s+हूँ)',
        caseSensitive: false,
      ),
    ];

    for (final p in patterns) {
      final m = p.firstMatch(text);
      if (m != null) {
        final cleaned = _cleanTrailingFillers(m.group(1)!);
        if (cleaned.length >= 2) {
          return _titleCaseIfAscii(cleaned);
        }
      }
    }

    // Fallback: check known city aliases from VoiceSearchParser
    final searchRes = VoiceSearchParser.parse(text);
    return searchRes.city;
  }

  static int? _extractAge(String text) {
    final patterns = [
      RegExp(
        r'(?:age\s+is|age\s*:|i\s+am|umr|उम्र)\s+(\d{1,2})\s*(?:years?|saal|साल)?',
        caseSensitive: false,
      ),
      RegExp(
        r'(\d{1,2})\s+(?:years\s+old|saal\s+ka|साल\s+का)',
        caseSensitive: false,
      ),
    ];
    for (final p in patterns) {
      final m = p.firstMatch(text);
      if (m != null) {
        final val = int.tryParse(m.group(1)!);
        if (val != null && val >= 14 && val <= 90) return val;
      }
    }
    return null;
  }

  static String? _extractSkill(String text) {
    final searchRes = VoiceSearchParser.parse(text);
    if (searchRes.skill != null) {
      return _skillCanonicalMap[searchRes.skill] ?? searchRes.skill;
    }

    final m = RegExp(
      r'(?:my\s+skill\s+is|skill\s+is|i\s+work\s+as|mera\s+kaam|मेरा\s+काम|हुनर)\s+([a-zA-Z\u0900-\u097F\s]{2,35}?)' +
          _boundary,
      caseSensitive: false,
    ).firstMatch(text);
    if (m != null) {
      final cleaned = _cleanTrailingFillers(m.group(1)!);
      if (cleaned.length >= 2) return _titleCaseIfAscii(cleaned);
    }
    return null;
  }

  static double? _extractExperience(String text) {
    final expMatch = RegExp(
      r'(?:experience\s+(?:is\s+)?|अनुभव\s+)(\d+(?:\.\d+)?)\s*(?:years?|yrs?|साल|saal)?',
      caseSensitive: false,
    ).firstMatch(text);
    if (expMatch != null) {
      return double.tryParse(expMatch.group(1)!);
    }
    if (text.contains('अनुभव') || text.toLowerCase().contains('experience')) {
      return HindiNumberConverter.extractExperience(text);
    }
    return null;
  }

  static int? _extractSalary(String text) {
    final salMatch = RegExp(
      r'(?:salary\s+(?:is\s+)?|वेतन\s+|सैलरी\s+)(\d{3,6})',
      caseSensitive: false,
    ).firstMatch(text);
    if (salMatch != null) {
      return int.tryParse(salMatch.group(1)!);
    }
    final rupeeMatch = RegExp(
      r'(\d{3,6})\s*(?:rupees|rs|रुपये|रुपए|per\s+month|माह)',
      caseSensitive: false,
    ).firstMatch(text);
    if (rupeeMatch != null) {
      return int.tryParse(rupeeMatch.group(1)!);
    }
    return null;
  }

  static String? _extractCompany(String text) {
    final m = RegExp(
      r'(?:company\s+name\s+is|my\s+company\s+is|company\s+is|कंपनी\s+का\s+नाम)\s+([a-zA-Z\u0900-\u097F0-9\s.&\-]{2,50}?)' +
          _boundary,
      caseSensitive: false,
    ).firstMatch(text);
    if (m != null) {
      final cleaned = _cleanTrailingFillers(m.group(1)!);
      if (cleaned.length >= 2) return _titleCaseIfAscii(cleaned);
    }
    return null;
  }

  static String _cleanTrailingFillers(String input) {
    return input
        .replaceAll(RegExp(r'[\s,.\-]+$'), '')
        .replaceAll(RegExp(r'\s+(?:hai|हैं|है|hoon|हूँ)$', caseSensitive: false), '')
        .trim();
  }

  static String _titleCaseIfAscii(String input) {
    if (RegExp(r'[\u0900-\u097F]').hasMatch(input)) return input;
    return input
        .split(RegExp(r'\s+'))
        .where((w) => w.isNotEmpty)
        .map((w) => w[0].toUpperCase() + (w.length > 1 ? w.substring(1) : ''))
        .join(' ');
  }
}
