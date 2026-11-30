import 'package:flutter/material.dart';
import '../core/utils/voice_search_parser.dart';
import '../models/application_model.dart';
import '../models/category_model.dart';
import '../models/city_model.dart';
import '../models/job_model.dart';
import '../services/api_service.dart';
import '../services/offline_service.dart';
import '../services/tts_service.dart';

class JobProvider extends ChangeNotifier {
  final ApiService _apiService = ApiService();
  final OfflineService _offlineService = OfflineService();
  final TtsService _tts = TtsService();

  List<JobModel> _allJobs = [];
  List<JobModel> _matchedJobs = [];
  List<ApplicationModel> _myApplications = [];
  List<CategoryModel> _categories = [];
  List<CityModel> _cities = [];

  bool _isLoading = false;
  bool _isOffline = false;
  String? _selectedCategory;
  String? _selectedCity;
  String? _activeVoiceSearchQuery;
  int _pendingQueueCount = 0;

  List<JobModel> get jobs => _allJobs;
  List<JobModel> get matchedJobs => _matchedJobs;
  List<ApplicationModel> get myApplications => _myApplications;
  List<CategoryModel> get categories => _categories;
  List<CityModel> get cities => _cities;
  bool get isLoading => _isLoading;
  bool get isOffline => _isOffline;
  String? get selectedCategory => _selectedCategory;
  String? get selectedCity => _selectedCity;
  String? get activeVoiceSearchQuery => _activeVoiceSearchQuery;
  int get pendingQueueCount => _pendingQueueCount;

  JobProvider() {
    loadInitialData();
  }

  Future<void> loadInitialData() async {
    await fetchCategoriesAndCities();
    await fetchJobs();
    await checkOfflineQueue();
  }

  // 1. Fetch Categories & Cities
  Future<void> fetchCategoriesAndCities() async {
    try {
      _categories = await _apiService.getCategories();
      _cities = await _apiService.getCities();
      notifyListeners();
    } catch (_) {}
  }

  // 2. Fetch Jobs (with Offline Fallback)
  Future<void> fetchJobs({String? skill, String? city, String? userProfileSkill, String? userProfileCity}) async {
    _isLoading = true;
    _selectedCategory = skill;
    _selectedCity = city;
    notifyListeners();

    try {
      final fetched = await _apiService.getJobs(
        skill: skill,
        city: city,
        perPage: 30,
      );

      _allJobs = fetched;
      _isOffline = false;

      // Cache jobs locally for offline mode
      await _offlineService.cacheJobs(fetched);

      // Match jobs to candidate's own skill & city
      _computeMatchedJobs(userProfileSkill, userProfileCity);

      // Sync any offline queued applications now that connection is alive
      await syncOfflineApplications();
    } catch (e) {
      // Offline fallback: load from SQLite database
      _isOffline = true;
      _allJobs = await _offlineService.getCachedJobs(skill: skill, city: city);
      _computeMatchedJobs(userProfileSkill, userProfileCity);
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  void _computeMatchedJobs(String? userSkill, String? userCity) {
    if (userSkill == null && userCity == null) {
      _matchedJobs = _allJobs;
      return;
    }

    _matchedJobs = _allJobs.where((j) {
      bool skillMatch = userSkill != null &&
          (j.title.toLowerCase().contains(userSkill.toLowerCase()) ||
              (j.categoryName != null && j.categoryName!.toLowerCase().contains(userSkill.toLowerCase())));
      bool cityMatch = userCity != null && j.city.toLowerCase().contains(userCity.toLowerCase());
      return skillMatch || cityMatch;
    }).toList();

    if (_matchedJobs.isEmpty) {
      _matchedJobs = _allJobs;
    }
  }

  // 3. Voice Search Integration
  Future<void> searchByVoice(String spokenQuery, {String? userSkill, String? userCity}) async {
    _activeVoiceSearchQuery = spokenQuery;
    final parsed = VoiceSearchParser.parse(spokenQuery);

    await fetchJobs(
      skill: parsed.skill,
      city: parsed.city,
      userProfileSkill: userSkill,
      userProfileCity: userCity,
    );

    // Speak confirmation of search results
    int count = _allJobs.length;
    String feedback = '';
    if (parsed.skill != null && parsed.city != null) {
      feedback = '${parsed.city} में ${parsed.skill} के लिए $count काम मिले हैं।';
    } else if (parsed.city != null) {
      feedback = '${parsed.city} में कुल $count काम उपलब्ध हैं।';
    } else if (parsed.skill != null) {
      feedback = '${parsed.skill} के लिए $count काम उपलब्ध हैं।';
    } else {
      feedback = 'आपके लिए $count काम मिले हैं।';
    }
    _tts.speak(feedback);
  }

  void clearVoiceSearch() {
    _activeVoiceSearchQuery = null;
    fetchJobs();
  }

  // 4. Read Job Aloud (Speaker Button)
  void speakJob(JobModel job) {
    _tts.speak(job.toReadAloudHindi());
  }

  void stopSpeech() {
    _tts.stop();
  }

  // 5. Apply to Job (Supports Online Direct & Offline Queue)
  Future<bool> applyToJob(JobModel job) async {
    try {
      final res = await _apiService.applyJob(job.id);
      if (res['status'] == 'success') {
        _tts.speak('बधाई! ${job.title} के लिए आपका आवेदन जमा हो गया है।');
        await fetchMyApplications();
        return true;
      }
      return false;
    } catch (e) {
      // Offline fallback: Queue application locally
      final queued = await _offlineService.queueOfflineApplication(job);
      if (queued) {
        _pendingQueueCount++;
        _tts.speak('इंटरनेट नहीं होने के कारण आपका आवेदन सुरक्षित रख लिया गया है। ऑनलाइन आते ही यह स्वतः भेज दिया जाएगा।');
        notifyListeners();
        return true;
      }
      return false;
    }
  }

  // 6. Fetch Seeker's Applications
  Future<void> fetchMyApplications() async {
    try {
      _myApplications = await _apiService.getSeekerApplications();
      notifyListeners();
    } catch (_) {}
  }

  // 7. Offline Queue Management
  Future<void> checkOfflineQueue() async {
    _pendingQueueCount = await _offlineService.getPendingQueueCount();
    notifyListeners();
  }

  Future<void> syncOfflineApplications() async {
    if (_pendingQueueCount > 0) {
      final synced = await _offlineService.syncPendingApplications(_apiService);
      if (synced > 0) {
        _pendingQueueCount = await _offlineService.getPendingQueueCount();
        _tts.speak('$synced ऑफलाइन आवेदन सफलतापूर्वक सर्वर पर भेज दिए गए हैं।');
        await fetchMyApplications();
        notifyListeners();
      }
    }
  }
}
