import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../core/theme/app_theme.dart';
import '../../models/category_model.dart';
import '../../models/city_model.dart';
import '../../models/recruiter_models.dart';
import '../../providers/recruiter_provider.dart';
import '../../services/api_service.dart';

/// Create a new job, or edit an existing one when [existing] is provided.
class PostJobScreen extends StatefulWidget {
  final RecruiterJobModel? existing;
  const PostJobScreen({super.key, this.existing});

  @override
  State<PostJobScreen> createState() => _PostJobScreenState();
}

class _PostJobScreenState extends State<PostJobScreen> {
  final _formKey = GlobalKey<FormState>();
  final _api = ApiService();

  final _titleCtrl = TextEditingController();
  final _descCtrl = TextEditingController();
  final _vacanciesCtrl = TextEditingController(text: '1');
  final _salaryMinCtrl = TextEditingController();
  final _salaryMaxCtrl = TextEditingController();
  final _cityCtrl = TextEditingController();
  final _districtCtrl = TextEditingController();
  final _expCtrl = TextEditingController(text: '0');

  int? _categoryId;
  String _shift = 'day';
  List<CategoryModel> _categories = [];
  List<CityModel> _cities = [];
  bool _loadingMeta = true;
  bool _saving = false;

  bool get _isEdit => widget.existing != null;

  @override
  void initState() {
    super.initState();
    _prefill();
    _loadMeta();
  }

  void _prefill() {
    final j = widget.existing;
    if (j == null) return;
    _titleCtrl.text = j.title;
    _descCtrl.text = j.description;
    _vacanciesCtrl.text = j.vacancies.toString();
    _salaryMinCtrl.text = j.salaryMin > 0 ? j.salaryMin.toString() : '';
    _salaryMaxCtrl.text = j.salaryMax > 0 ? j.salaryMax.toString() : '';
    _cityCtrl.text = j.city;
    _districtCtrl.text = j.district ?? '';
    _expCtrl.text = j.experienceRequired.toString();
    _categoryId = j.categoryId;
    _shift = j.shift;
  }

  Future<void> _loadMeta() async {
    try {
      final cats = await _api.getCategories();
      final cities = await _api.getCities();
      if (mounted) {
        setState(() {
          _categories = cats;
          _cities = cities;
          _loadingMeta = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loadingMeta = false);
    }
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    if (_categoryId == null) {
      _snack('कृपया नौकरी की श्रेणी चुनें');
      return;
    }

    final min = int.tryParse(_salaryMinCtrl.text.trim()) ?? 0;
    final max = int.tryParse(_salaryMaxCtrl.text.trim()) ?? 0;
    if (max > 0 && max < min) {
      _snack('अधिकतम वेतन, न्यूनतम वेतन से कम नहीं हो सकता');
      return;
    }

    final data = <String, dynamic>{
      'title': _titleCtrl.text.trim(),
      'category_id': _categoryId,
      'description': _descCtrl.text.trim(),
      'vacancies': int.tryParse(_vacanciesCtrl.text.trim()) ?? 1,
      'salary_min': min,
      'salary_max': max,
      'city': _cityCtrl.text.trim(),
      'district': _districtCtrl.text.trim(),
      'experience_required': double.tryParse(_expCtrl.text.trim()) ?? 0,
      'shift': _shift,
    };

    setState(() => _saving = true);
    final prov = context.read<RecruiterProvider>();
    final (ok, msg) = _isEdit
        ? await prov.updateJob(widget.existing!.id, data)
        : await prov.createJob(data);
    if (!mounted) return;
    setState(() => _saving = false);

    if (ok) {
      Navigator.pop(context);
      _snack(msg.isNotEmpty ? msg : 'सेव हो गया');
    } else {
      _snack(msg.isNotEmpty ? msg : 'सेव करने में समस्या हुई');
    }
  }

  void _snack(String m) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(m)));
  }

  @override
  void dispose() {
    _titleCtrl.dispose();
    _descCtrl.dispose();
    _vacanciesCtrl.dispose();
    _salaryMinCtrl.dispose();
    _salaryMaxCtrl.dispose();
    _cityCtrl.dispose();
    _districtCtrl.dispose();
    _expCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: AppTheme.recruiter,
        title: Text(_isEdit ? 'नौकरी संपादित करें' : 'नई नौकरी पोस्ट करें'),
      ),
      body: _loadingMeta
          ? const Center(child: CircularProgressIndicator())
          : SafeArea(
              child: Form(
                key: _formKey,
                child: ListView(
                  padding: const EdgeInsets.all(20),
                  children: [
                    _label('नौकरी का शीर्षक *'),
                    TextFormField(
                      controller: _titleCtrl,
                      decoration: const InputDecoration(
                          hintText: 'जैसे: ड्राइवर, वेल्डर, सुरक्षा गार्ड'),
                      validator: (v) => (v == null || v.trim().length < 3)
                          ? 'कृपया मान्य शीर्षक दर्ज करें'
                          : null,
                    ),
                    const SizedBox(height: 16),
                    _label('श्रेणी *'),
                    DropdownButtonFormField<int>(
                      initialValue: _categoryId,
                      isExpanded: true,
                      decoration: const InputDecoration(),
                      hint: const Text('श्रेणी चुनें'),
                      items: _categories
                          .map((c) => DropdownMenuItem(
                                value: c.id,
                                child: Text(c.name),
                              ))
                          .toList(),
                      onChanged: (v) => setState(() => _categoryId = v),
                    ),
                    const SizedBox(height: 16),
                    _label('विवरण *'),
                    TextFormField(
                      controller: _descCtrl,
                      maxLines: 4,
                      decoration: const InputDecoration(
                          hintText: 'काम का विवरण, ज़िम्मेदारियाँ, शर्तें...'),
                      validator: (v) => (v == null || v.trim().length < 10)
                          ? 'कृपया थोड़ा और विवरण दें'
                          : null,
                    ),
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              _label('रिक्तियाँ'),
                              TextFormField(
                                controller: _vacanciesCtrl,
                                keyboardType: TextInputType.number,
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              _label('अनुभव (वर्ष)'),
                              TextFormField(
                                controller: _expCtrl,
                                keyboardType: TextInputType.number,
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              _label('न्यूनतम वेतन (₹)'),
                              TextFormField(
                                controller: _salaryMinCtrl,
                                keyboardType: TextInputType.number,
                                decoration:
                                    const InputDecoration(hintText: '12000'),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              _label('अधिकतम वेतन (₹)'),
                              TextFormField(
                                controller: _salaryMaxCtrl,
                                keyboardType: TextInputType.number,
                                decoration:
                                    const InputDecoration(hintText: '18000'),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    _label('शहर *'),
                    _cities.isEmpty
                        ? TextFormField(
                            controller: _cityCtrl,
                            decoration:
                                const InputDecoration(hintText: 'जैसे: पटना'),
                            validator: (v) => (v == null || v.trim().isEmpty)
                                ? 'कृपया शहर दर्ज करें'
                                : null,
                          )
                        : DropdownButtonFormField<String>(
                            initialValue: _cityCtrl.text.isEmpty
                                ? null
                                : _cityCtrl.text,
                            isExpanded: true,
                            decoration: const InputDecoration(),
                            hint: const Text('शहर चुनें'),
                            items: _cities
                                .map((c) => DropdownMenuItem(
                                      value: c.name,
                                      child: Text('${c.name} (${c.district})'),
                                    ))
                                .toList(),
                            onChanged: (v) {
                              final city = _cities.firstWhere(
                                  (c) => c.name == v,
                                  orElse: () => _cities.first);
                              setState(() {
                                _cityCtrl.text = city.name;
                                _districtCtrl.text = city.district;
                              });
                            },
                            validator: (v) => (v == null || v.isEmpty)
                                ? 'कृपया शहर चुनें'
                                : null,
                          ),
                    const SizedBox(height: 16),
                    _label('शिफ्ट'),
                    Wrap(
                      spacing: 8,
                      children: [
                        _shiftChip('day', 'दिन'),
                        _shiftChip('night', 'रात'),
                        _shiftChip('rotational', 'रोटेशनल'),
                        _shiftChip('flexible', 'लचीली'),
                      ],
                    ),
                    const SizedBox(height: 32),
                    ElevatedButton.icon(
                      onPressed: _saving ? null : _save,
                      style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.recruiter),
                      icon: _saving
                          ? const SizedBox(
                              width: 20,
                              height: 20,
                              child: CircularProgressIndicator(
                                  color: Colors.white, strokeWidth: 2))
                          : const Icon(Icons.check_circle_outline),
                      label: Text(_isEdit ? 'बदलाव सेव करें' : 'नौकरी पोस्ट करें'),
                    ),
                  ],
                ),
              ),
            ),
    );
  }

  Widget _label(String t) => Padding(
        padding: const EdgeInsets.only(bottom: 6, top: 2),
        child: Text(t,
            style: const TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w600,
                color: AppTheme.textDark)),
      );

  Widget _shiftChip(String value, String label) {
    final selected = _shift == value;
    return ChoiceChip(
      label: Text(label),
      selected: selected,
      selectedColor: AppTheme.recruiter.withValues(alpha: 0.15),
      onSelected: (_) => setState(() => _shift = value),
    );
  }
}
