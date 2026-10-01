import 'package:flutter_test/flutter_test.dart';
import 'package:arsipku_mobile/main.dart';

void main() {
  testWidgets('App shows login screen when not logged in', (WidgetTester tester) async {
    await tester.pumpWidget(const ArsipkuApp());
    await tester.pump();

    expect(find.text('Arsipku'), findsWidgets);
  });
}