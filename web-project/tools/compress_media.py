"""
Compress images (JPG, PNG, WEBP) and videos (MP4, WEBM) in place if smaller.
Usage:
  python compress_media.py <file_path>   # Compress a single uploaded file
  python compress_media.py               # Compress all files in assets/images & assets/videos
"""

import os
import shutil
import subprocess
import sys


def compress_image(path: str, always_replace: bool = False) -> bool:
    from PIL import Image, ImageOps

    ext = os.path.splitext(path)[1].lower()
    if ext not in ('.jpg', '.jpeg', '.png', '.webp', '.gif'):
        return False

    orig_size = os.path.getsize(path)
    tmp_path = path + '.tmp' + ext
    try:
        with Image.open(path) as img:
            img = ImageOps.exif_transpose(img)
            max_dim = 1200
            if max(img.size) > max_dim:
                img.thumbnail((max_dim, max_dim), Image.Resampling.LANCZOS)

            if ext in ('.jpg', '.jpeg'):
                if img.mode in ('RGBA', 'P', 'LA'):
                    img = img.convert('RGB')
                img.save(tmp_path, format='JPEG', quality=82, optimize=True, progressive=True)
            elif ext == '.png':
                img.save(tmp_path, format='PNG', optimize=True)
            elif ext == '.webp':
                img.save(tmp_path, format='WEBP', quality=82, method=6)
            elif ext == '.gif':
                img.save(tmp_path, format='GIF')

        if os.path.exists(tmp_path):
            new_size = os.path.getsize(tmp_path)
            if new_size > 0 and (always_replace or new_size < orig_size):
                os.replace(tmp_path, path)
                return True
            os.remove(tmp_path)
    except Exception:
        if os.path.exists(tmp_path):
            os.remove(tmp_path)
    return False


def get_ffmpeg() -> str | None:
    exe = shutil.which('ffmpeg')
    if exe:
        return exe
    try:
        import imageio_ffmpeg
        return imageio_ffmpeg.get_ffmpeg_exe()
    except Exception:
        return None


def compress_video(path: str) -> bool:
    ext = os.path.splitext(path)[1].lower()
    if ext not in ('.mp4', '.webm'):
        return False

    ffmpeg = get_ffmpeg()
    if not ffmpeg:
        return False

    orig_size = os.path.getsize(path)
    tmp_path = path + '.tmp' + ext
    if ext == '.mp4':
        cmd = [
            ffmpeg, '-y', '-i', path,
            '-vf', "scale='min(1280,iw)':-2",
            '-c:v', 'libx264', '-crf', '28', '-preset', 'medium',
            '-pix_fmt', 'yuv420p',
            '-movflags', '+faststart',
            '-c:a', 'aac', '-b:a', '96k',
            tmp_path
        ]
    else:
        cmd = [
            ffmpeg, '-y', '-i', path,
            '-vf', "scale='min(1280,iw)':-2",
            '-c:v', 'libvpx-vp9', '-crf', '33', '-b:v', '0',
            '-c:a', 'libopus', '-b:a', '96k',
            tmp_path
        ]

    try:
        res = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
        if res.returncode == 0 and os.path.exists(tmp_path):
            new_size = os.path.getsize(tmp_path)
            if 0 < new_size < orig_size:
                os.replace(tmp_path, path)
                return True
            os.remove(tmp_path)
    except Exception:
        if os.path.exists(tmp_path):
            os.remove(tmp_path)
    return False


def compress_file(path: str, strip_exif: bool = False) -> bool:
    ext = os.path.splitext(path)[1].lower()
    if ext in ('.jpg', '.jpeg', '.png', '.webp', '.gif'):
        return compress_image(path, always_replace=strip_exif)
    if ext in ('.mp4', '.webm'):
        return compress_video(path)
    return False


def main() -> int:
    args = sys.argv[1:]
    strip_exif = False
    if '--strip-exif' in args:
        strip_exif = True
        args = [a for a in args if a != '--strip-exif']

    if args:
        ok = True
        for target in args:
            if os.path.isfile(target):
                if not compress_file(target, strip_exif=strip_exif):
                    ok = False
        return 0 if ok else 1

    base_dir = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    for sub in ('assets/images', 'assets/videos'):
        folder = os.path.join(base_dir, sub)
        if not os.path.isdir(folder):
            continue
        for root, _, files in os.walk(folder):
            for name in files:
                compress_file(os.path.join(root, name))
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
