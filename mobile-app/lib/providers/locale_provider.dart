import 'package:flutter/material.dart';
import '../services/storage_service.dart';

class LocaleProvider extends ChangeNotifier {
  String _locale = 'hi'; // Hindi default

  String get locale => _locale;
  bool get isHindi => _locale == 'hi';

  LocaleProvider() {
    _locale = StorageService.getLocale();
  }

  Future<void> toggleLocale() async {
    _locale = _locale == 'hi' ? 'en' : 'hi';
    await StorageService.saveLocale(_locale);
    notifyListeners();
  }

  Future<void> setLocale(String lang) async {
    if (lang == 'hi' || lang == 'en') {
      _locale = lang;
      await StorageService.saveLocale(lang);
      notifyListeners();
    }
  }
}
