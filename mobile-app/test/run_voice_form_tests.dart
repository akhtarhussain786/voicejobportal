import '../lib/core/utils/voice_form_parser.dart';

int _passed = 0;
int _failed = 0;

void _check(String label, bool cond, [String? detail]) {
  if (cond) {
    _passed++;
    print('  [PASS] $label');
  } else {
    _failed++;
    print('  [FAIL] $label ${detail != null ? "($detail)" : ""}');
  }
}

void main() {
  print('=================================================================');
  print('   VOICE-FIRST JOB PORTAL - VOICE FORM AUTO-FILL TEST SUITE      ');
  print('=================================================================\n');

  // 1. English full multi-field sentence
  final eng = VoiceFormParser.parse(
    'My name is Akhtar Hussain, my mobile number is 9876543210, my email is akhtar@gmail.com, and my address is Purnia, Bihar.',
  );
  _check('English: Name detected', eng.name == 'Akhtar Hussain', 'got: ${eng.name}');
  _check('English: Mobile detected', eng.mobile == '9876543210', 'got: ${eng.mobile}');
  _check('English: Email detected', eng.email == 'akhtar@gmail.com', 'got: ${eng.email}');
  _check('English: Address detected', eng.address == 'Purnia, Bihar', 'got: ${eng.address}');

  // 2. Hindi multi-field sentence with Devanagari digits
  final hi = VoiceFormParser.parse(
    'मेरा नाम सुरेश यादव है, मोबाइल नंबर ९१२३४५६७८०, मेरा पता पटना है, मेरा काम ड्राइवर',
  );
  _check('Hindi: Name detected', hi.name == 'सुरेश यादव', 'got: ${hi.name}');
  _check('Hindi: Mobile detected', hi.mobile == '9123456780', 'got: ${hi.mobile}');
  _check('Hindi: Address detected', hi.address == 'पटना', 'got: ${hi.address}');
  _check('Hindi: Skill detected', hi.skill == 'Driver', 'got: ${hi.skill}');

  // 3. Hinglish out-of-order + spoken email + age
  final mix = VoiceFormParser.parse(
    'I live in Gaya, age is 23 years, my email is suresh at gmail dot com, my phone number is 9988776655, mera naam Suresh Kumar hai',
  );
  _check('Hinglish out-of-order: Address', mix.address == 'Gaya', 'got: ${mix.address}');
  _check('Hinglish out-of-order: Age', mix.age == 23, 'got: ${mix.age}');
  _check('Hinglish out-of-order: Spoken email', mix.email == 'suresh@gmail.com', 'got: ${mix.email}');
  _check('Hinglish out-of-order: Mobile', mix.mobile == '9988776655', 'got: ${mix.mobile}');
  _check('Hinglish out-of-order: Name', mix.name == 'Suresh Kumar', 'got: ${mix.name}');

  // 4. Experience, Salary, Company
  final extra = VoiceFormParser.parse(
    'My name is Ramesh Sharma, company name is Bihar Logistics, experience 3 years, salary 18000',
  );
  _check('Recruiter: Company detected', extra.company == 'Bihar Logistics', 'got: ${extra.company}');
  _check('Seeker: Experience detected', extra.experienceYears == 3.0, 'got: ${extra.experienceYears}');
  _check('Seeker: Salary detected', extra.expectedSalary == 18000, 'got: ${extra.expectedSalary}');

  // 5. Empty input handling
  final empty = VoiceFormParser.parse('   ');
  _check('Empty input hasAnyField is false', !empty.hasAnyField);

  print('\n=================================================================');
  print('   VOICE FORM TEST SUMMARY: $_passed PASSED, $_failed FAILED');
  print('=================================================================');
  if (_failed > 0) {
    throw StateError('$_failed test(s) failed');
  }
}
