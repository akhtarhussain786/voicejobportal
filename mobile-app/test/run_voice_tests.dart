import '../lib/core/utils/hindi_number_converter.dart';
import '../lib/core/utils/voice_search_parser.dart';

void main() {
  print('=================================================================');
  print('   VOICE-FIRST JOB PORTAL - STAGE 4 VOICE LOGIC TEST SUITE       ');
  print('=================================================================\n');

  int passed = 0;
  int failed = 0;

  void assertTest(String name, bool condition) {
    if (condition) {
      passed++;
      print('  [PASS] $name');
    } else {
      failed++;
      print('  [FAIL] $name');
    }
  }

  // 1. Devanagari numerals to ASCII digits
  assertTest(
    'Devanagari numerals conversion (०-९ -> 0-9)',
    HindiNumberConverter.convertDevanagariDigits('०१२३४५६७८९') == '0123456789' &&
        HindiNumberConverter.convertDevanagariDigits('उम्र २५ साल') == 'उम्र 25 साल',
  );

  // 2. Hindi word numbers to digits
  assertTest(
    'Extract integer from Hindi words ("पच्चीस" -> 25)',
    HindiNumberConverter.extractNumber('पच्चीस') == 25,
  );
  assertTest(
    'Extract integer from words with units ("बीस हज़ार" -> 20000)',
    HindiNumberConverter.extractNumber('बीस हज़ार') == 20000,
  );
  assertTest(
    'Extract integer from mixed verbal string ("18000 रुपये")',
    HindiNumberConverter.extractNumber('18000 रुपये') == 18000,
  );
  assertTest(
    'Extract integer from Devanagari numerals ("१५०००" -> 15000)',
    HindiNumberConverter.extractNumber('१५०००') == 15000,
  );

  // 3. Experience years extraction with fractions
  assertTest(
    'Extract fractional experience "डेढ़ साल" -> 1.5',
    HindiNumberConverter.extractExperience('डेढ़ साल') == 1.5,
  );
  assertTest(
    'Extract fractional experience "ढाई साल" -> 2.5',
    HindiNumberConverter.extractExperience('ढाई साल का अनुभव') == 2.5,
  );
  assertTest(
    'Extract fractional experience "साढ़े चार साल" -> 4.5',
    HindiNumberConverter.extractExperience('साढ़े चार साल') == 4.5,
  );
  assertTest(
    'Extract direct number experience "3 साल" -> 3.0',
    HindiNumberConverter.extractExperience('3 साल') == 3.0,
  );

  // 4. Mobile number extraction from spoken verbal digits
  assertTest(
    'Extract 10-digit mobile from verbal digits ("नौ आठ सात छह पाँच चार तीन दो एक शून्य")',
    HindiNumberConverter.extractMobile('नौ आठ सात छह पाँच चार तीन दो एक शून्य') == '9876543210',
  );
  assertTest(
    'Extract 10-digit mobile from Devanagari ("९१२३४५६७८०")',
    HindiNumberConverter.extractMobile('मेरा नंबर ९१२३४५६७८० है') == '9123456780',
  );

  // 5. Affirmative & Negative confirmation
  assertTest(
    'Confirm affirmative "हाँ" / "हां" / "जी हाँ"',
    HindiNumberConverter.isAffirmative('हाँ') &&
        HindiNumberConverter.isAffirmative('हां बिल्कुल') &&
        HindiNumberConverter.isAffirmative('जी हाँ') &&
        !HindiNumberConverter.isAffirmative('नहीं'),
  );
  assertTest(
    'Confirm negative "नहीं" / "नही" / "गलत"',
    HindiNumberConverter.isNegative('नहीं') &&
        HindiNumberConverter.isNegative('नही गलत है') &&
        !HindiNumberConverter.isNegative('हाँ'),
  );

  // 6. Voice Search Parsing
  final res1 = VoiceSearchParser.parse('पटना में ड्राइवर का काम चाहिए');
  assertTest(
    'Parse query "पटना में ड्राइवर का काम चाहिए" -> City: Patna, Skill: driver',
    res1.city == 'Patna' && res1.skill == 'driver',
  );

  final res2 = VoiceSearchParser.parse('गया में सुरक्षा गार्ड की नौकरी');
  assertTest(
    'Parse query "गया में सुरक्षा गार्ड की नौकरी" -> City: Gaya, Skill: guard',
    res2.city == 'Gaya' && res2.skill == 'guard',
  );

  final res3 = VoiceSearchParser.parse('मुजफ्फरपुर में रसोइया चाहिए');
  assertTest(
    'Parse query "मुजफ्फरपुर में रसोइया चाहिए" -> City: Muzaffarpur, Skill: cook',
    res3.city == 'Muzaffarpur' && res3.skill == 'cook',
  );

  final res4 = VoiceSearchParser.parse('दानापुर में इलेक्ट्रीशियन का काम');
  assertTest(
    'Parse query "दानापुर में इलेक्ट्रीशियन का काम" -> City: Patna, Skill: electrician',
    res4.city == 'Patna' && res4.skill == 'electrician',
  );

  print('\n=================================================================');
  print('   TEST SUMMARY: $passed PASSED, $failed FAILED');
  print('=================================================================');

  if (failed == 0) {
    print('>>> ALL VOICE PROCESSING TESTS PASSED SUCCESSFULLY! <<<');
  }
}
