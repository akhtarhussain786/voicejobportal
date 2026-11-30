import 'package:flutter_test/flutter_test.dart';
import 'package:mobile_app/core/theme/app_theme.dart';
import 'package:mobile_app/core/utils/hindi_number_converter.dart';
import 'package:mobile_app/core/utils/voice_search_parser.dart';

void main() {
  test('App theme and voice utilities smoke test', () {
    expect(AppTheme.primary, isNotNull);
    expect(HindiNumberConverter.convertDevanagariDigits('१२३'), equals('123'));
    
    final search = VoiceSearchParser.parse('पटना में ड्राइवर का काम');
    expect(search.city, equals('Patna'));
    expect(search.skill, equals('driver'));
  });
}
