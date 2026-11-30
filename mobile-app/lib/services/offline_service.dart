import 'dart:convert';
import 'package:sqflite/sqflite.dart';
import 'package:path/path.dart' as p;
import '../models/job_model.dart';
import 'api_service.dart';

class OfflineService {
  static final OfflineService _instance = OfflineService._internal();
  factory OfflineService() => _instance;
  OfflineService._internal();

  Database? _db;

  Future<Database> get database async {
    if (_db != null) return _db!;
    _db = await _initDatabase();
    return _db!;
  }

  Future<Database> _initDatabase() async {
    final dbPath = await getDatabasesPath();
    final path = p.join(dbPath, 'voicejobportal_offline.db');

    return await openDatabase(
      path,
      version: 1,
      onCreate: (db, version) async {
        // Cached Jobs Table for offline browsing
        await db.execute('''
          CREATE TABLE cached_jobs (
            id INTEGER PRIMARY KEY,
            recruiter_id INTEGER,
            title TEXT,
            category_id INTEGER,
            category_name TEXT,
            description TEXT,
            vacancies INTEGER,
            salary_min INTEGER,
            salary_max INTEGER,
            city TEXT,
            district TEXT,
            experience_required REAL,
            shift TEXT,
            company_name TEXT,
            json_blob TEXT,
            cached_at TEXT
          )
        ''');

        // Offline Applications Queue
        await db.execute('''
          CREATE TABLE offline_applications_queue (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            job_id INTEGER NOT NULL UNIQUE,
            job_title TEXT,
            company_name TEXT,
            applied_at TEXT,
            sync_status TEXT DEFAULT 'pending'
          )
        ''');
      },
    );
  }

  // 1. Save jobs to local cache
  Future<void> cacheJobs(List<JobModel> jobs) async {
    final db = await database;
    final batch = db.batch();

    for (final job in jobs) {
      batch.insert(
        'cached_jobs',
        {
          'id': job.id,
          'recruiter_id': job.recruiterId,
          'title': job.title,
          'category_id': job.categoryId,
          'category_name': job.categoryName,
          'description': job.description,
          'vacancies': job.vacancies,
          'salary_min': job.salaryMin,
          'salary_max': job.salaryMax,
          'city': job.city,
          'district': job.district,
          'experience_required': job.experienceRequired,
          'shift': job.shift,
          'company_name': job.companyName,
          'json_blob': jsonEncode(job.toMap()),
          'cached_at': DateTime.now().toIso8601String(),
        },
        conflictAlgorithm: ConflictAlgorithm.replace,
      );
    }

    await batch.commit(noResult: true);
  }

  // 2. Retrieve offline cached jobs
  Future<List<JobModel>> getCachedJobs({String? skill, String? city}) async {
    final db = await database;
    String whereClause = '1=1';
    List<dynamic> whereArgs = [];

    if (skill != null && skill.isNotEmpty) {
      whereClause += ' AND (title LIKE ? OR category_name LIKE ?)';
      whereArgs.add('%$skill%');
      whereArgs.add('%$skill%');
    }
    if (city != null && city.isNotEmpty) {
      whereClause += ' AND (city LIKE ? OR district LIKE ?)';
      whereArgs.add('%$city%');
      whereArgs.add('%$city%');
    }

    final List<Map<String, dynamic>> maps = await db.query(
      'cached_jobs',
      where: whereClause,
      whereArgs: whereArgs,
      orderBy: 'id DESC',
      limit: 30,
    );

    return maps.map((row) {
      final jsonBlob = jsonDecode(row['json_blob']);
      return JobModel.fromJson(jsonBlob);
    }).toList();
  }

  // 3. Queue an application when offline
  Future<bool> queueOfflineApplication(JobModel job) async {
    final db = await database;
    try {
      await db.insert(
        'offline_applications_queue',
        {
          'job_id': job.id,
          'job_title': job.title,
          'company_name': job.companyName,
          'applied_at': DateTime.now().toIso8601String(),
          'sync_status': 'pending',
        },
        conflictAlgorithm: ConflictAlgorithm.ignore,
      );
      return true;
    } catch (_) {
      return false;
    }
  }

  // 4. Get queued applications count
  Future<int> getPendingQueueCount() async {
    final db = await database;
    final res = await db.rawQuery(
      "SELECT COUNT(*) as count FROM offline_applications_queue WHERE sync_status = 'pending'",
    );
    return Sqflite.firstIntValue(res) ?? 0;
  }

  // 5. Sync offline applications when internet returns
  Future<int> syncPendingApplications(ApiService apiService) async {
    final db = await database;
    final List<Map<String, dynamic>> pending = await db.query(
      'offline_applications_queue',
      where: "sync_status = 'pending'",
    );

    int syncedCount = 0;
    for (final item in pending) {
      try {
        final jobId = item['job_id'] as int;
        await apiService.applyJob(jobId);
        await db.update(
          'offline_applications_queue',
          {'sync_status': 'synced'},
          where: 'id = ?',
          whereArgs: [item['id']],
        );
        syncedCount++;
      } catch (e) {
        // Keep pending if still failing
      }
    }
    return syncedCount;
  }
}
