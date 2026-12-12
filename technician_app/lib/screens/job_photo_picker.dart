import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../core/dispatch_widgets.dart';

class JobPhotoPicker extends StatefulWidget {
  const JobPhotoPicker({super.key});

  @override
  State<JobPhotoPicker> createState() => _JobPhotoPickerState();
}

class _JobPhotoPickerState extends State<JobPhotoPicker> {
  static const _limit = 4;
  static const _megabyte = 1024 * 1024;
  final _picker = ImagePicker();
  final _photos = <({XFile file, int bytes})>[];
  bool _choosing = false;
  String? _error;

  Future<void> _pick(ImageSource source) async {
    if (_choosing || _photos.length == _limit) return;
    setState(() {
      _choosing = true;
      _error = null;
    });

    try {
      final files = switch (source) {
        ImageSource.camera => [
          if (await _picker.pickImage(
                source: source,
                maxWidth: 1600,
                maxHeight: 1600,
                imageQuality: 75,
              )
              case final file?)
            file,
        ],
        ImageSource.gallery => await _picker.pickMultiImage(
          maxWidth: 1600,
          maxHeight: 1600,
          imageQuality: 75,
          limit: _limit - _photos.length,
        ),
      };
      final selected = <({XFile file, int bytes})>[];
      var total = _photos.fold(0, (sum, entry) => sum + entry.bytes);
      for (final file in files.take(_limit - _photos.length)) {
        final size = await file.length();
        if (size > 2 * _megabyte || total + size > 7 * _megabyte) {
          throw const FormatException(
            'Choose photos under 2 MB each and 7 MB total.',
          );
        }
        selected.add((file: file, bytes: size));
        total += size;
      }
      if (mounted) setState(() => _photos.addAll(selected));
    } on FormatException catch (error) {
      if (mounted) setState(() => _error = error.message);
    } catch (_) {
      if (mounted)
        setState(
          () => _error =
              'Could not open photos. Check device permissions and try again.',
        );
    } finally {
      if (mounted) setState(() => _choosing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final canAdd = !_choosing && _photos.length < _limit;
    return Scaffold(
      appBar: AppBar(title: const Text('Job photos')),
      body: DispatchScroll(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              'Selected photos (${_photos.length}/$_limit)',
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                OutlinedButton.icon(
                  onPressed: canAdd ? () => _pick(ImageSource.camera) : null,
                  icon: const Icon(Icons.photo_camera_outlined),
                  label: const Text('Take photo'),
                ),
                OutlinedButton.icon(
                  onPressed: canAdd ? () => _pick(ImageSource.gallery) : null,
                  icon: const Icon(Icons.photo_library_outlined),
                  label: const Text('Choose from gallery'),
                ),
              ],
            ),
            if (_error case final error?)
              Padding(
                padding: const EdgeInsets.only(top: 12),
                child: Semantics(
                  liveRegion: true,
                  child: Text(
                    error,
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.error,
                    ),
                  ),
                ),
              ),
            const SizedBox(height: 16),
            for (var index = 0; index < _photos.length; index++)
              DispatchRecord(
                child: ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: Image.file(
                    File(_photos[index].file.path),
                    width: 48,
                    height: 48,
                    fit: BoxFit.cover,
                    cacheWidth: 144,
                    excludeFromSemantics: true,
                  ),
                  title: Text('Photo ${index + 1}'),
                  trailing: IconButton(
                    tooltip: 'Remove photo ${index + 1}',
                    onPressed: _choosing
                        ? null
                        : () => setState(() => _photos.removeAt(index)),
                    icon: const Icon(Icons.close),
                  ),
                ),
              ),
            const SizedBox(height: 16),
            DispatchButton(
              label: _photos.length == 1 ? 'Upload photo' : 'Upload photos',
              busy: _choosing,
              onPressed: _photos.isEmpty
                  ? null
                  : () => Navigator.pop(
                      context,
                      _photos.map((photo) => photo.file.path).toList(),
                    ),
            ),
          ],
        ),
      ),
    );
  }
}
