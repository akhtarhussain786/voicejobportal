import 'package:flutter_test/flutter_test.dart';
import 'package:mobile_app/core/utils/hindi_number_converter.dart';
import 'package:mobile_app/core/utils/voice_search_parser.dart';

void main() {
  group('HindiNumberConverter Tests', () {
    test('Converts Devanagari numerals to ASCII digits', () {
      expect(HindiNumberConverter.convertDevanagariDigits('०१२३४५६७८९'), '0123456789');
      expect(HindiNumberConverter.convertDevanagariDigits('उम्र २५ साल'), 'उम्र 25 साल');
    });

    test('Extracts integer numbers from spoken Hindi words', () {
      expect(HindiNumberConverter.extractNumber('पच्चीस'), 25);
      expect(HindiNumberConverter.extractNumber('तीस साल'), 30);
      expect(HindiNumberConverter.extractNumber('बीस हज़ार'), 20000);
      expect(HindiNumberConverter.extractNumber('18000 रुपये'), 18000);
      expect(HindiNumberConverter.extractNumber('१५०००'), 15000);
    });

    test('Extracts experience years with fractions (डेढ़, ढाई, साढ़े)', () {
      expect(HindiNumberConverter.extractExperience('डेढ़ साल'), 1.5);
      expect(HindiNumberConverter.extractExperience('ढाई साल का अनुभव'), 2.5);
      expect(HindiNumberConverter.extractExperience('साढ़े चार साल'), 4.5);
      expect(HindiNumberConverter.extractExperience('3 साल'), 3.0);
    });

    test('Extracts 10-digit mobile number from verbal digits', () {
      expect(
        HindiNumberConverter.extractMobile('नौ आठ सात छह पाँच चार तीन दो एक शून्य'),
        '9876543210',
      );
      expect(
        HindiNumberConverter.extractMobile('मेरा नंबर ९१२३४५६७८० है'),
        '9123456780',
      );
    });

    test('Identifies affirmative and negative Hindi responses (हाँ / नहीं)', () {
      expect(HindiNumberConverter.isAffirmative('हाँ'), true);
      expect(HindiNumberConverter.isAffirmative('हां बिल्कुल'), true);
      expect(HindiNumberConverter.isAffirmative('जी हाँ'), true);
      expect(HindiNumberConverter.isAffirmative('नहीं'), false);

      expect(HindiNumberConverter.isNegative('नहीं'), true);
      expect(HindiNumberConverter.isNegative('नही गलत है'), true);
      expect(HindiNumberConverter.isNegative('हाँ'), false);
    });
  });

  group('VoiceSearchParser Tests', () {
    test('Parses city and skill from natural spoken Hindi query', () {
      final res1 = VoiceSearchParser.parse('पटना में ड्राइवर का काम चाहिए');
      expect(res1.city, 'Patna');
      expect(res1.skill, 'driver');

      final res2 = VoiceSearchParser.parse('गया में सुरक्षा गार्ड की नौकरी');
      expect(res2.city, 'Gaya');
      expect(res2.skill, 'guard');

      final res3 = VoiceSearchParser.parse('मुजफ्फरपुर में रसोइया चाहिए');
      expect(res3.city, 'Muzaffarpur');
      expect(res3.skill, 'cook');

      final res4 = VoiceSearchParser.parse('दानापुर में इलेक्ट्रीशियन');
      expect(res4.city, 'Patna');
      expect(res4.skill, 'electrician');
    });
  });
}
