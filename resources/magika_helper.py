"""Identify files with Google's Magika for rikymds/magika-php.

Input:  a JSON array of file paths on stdin.
Output: a JSON object on stdout:
        {"magika_version": "...", "model": "...",
         "results": {path: {label, mime_type, description, group, extensions,
                            is_text, score}
                     or {path: {"error": "..."}}}}

Exit codes: 0 ok, 2 bad input, 3 magika (or onnxruntime) cannot be imported.

onnxruntime is forced to a single thread. By default it starts one thread per
CPU core, which on shared hosting hits the per-account process/thread limit and
fails with "Resource temporarily unavailable".
"""
import json
import os
import sys

os.environ["OMP_NUM_THREADS"] = "1"

try:
    import onnxruntime as ort
except Exception as exc:  # pragma: no cover - depends on the environment
    sys.stderr.write("cannot import onnxruntime: %s\n" % exc)
    sys.exit(3)

_original_session = ort.InferenceSession


def _single_thread_session(path, sess_options=None, *args, **kwargs):
    options = sess_options or ort.SessionOptions()
    options.intra_op_num_threads = 1
    options.inter_op_num_threads = 1
    options.execution_mode = ort.ExecutionMode.ORT_SEQUENTIAL
    return _original_session(path, sess_options=options, *args, **kwargs)


ort.InferenceSession = _single_thread_session

try:
    from magika import Magika
except Exception as exc:  # pragma: no cover - depends on the environment
    sys.stderr.write("cannot import magika: %s\n" % exc)
    sys.exit(3)


def describe(res):
    if not res.ok:
        return {"error": str(res.status)}
    out = res.output
    return {
        "label": str(out.label),
        "mime_type": out.mime_type,
        "description": out.description,
        "group": out.group,
        "extensions": list(out.extensions),
        "is_text": bool(out.is_text),
        "score": float(res.score),
    }


def _call(obj, name):
    method = getattr(obj, name, None)
    try:
        return str(method()) if method else None
    except Exception:
        return None


def main():
    try:
        paths = json.load(sys.stdin)
        if not isinstance(paths, list) or not all(isinstance(p, str) for p in paths):
            raise ValueError("expected a JSON array of strings")
    except ValueError as exc:
        sys.stderr.write("bad input: %s\n" % exc)
        return 2

    magika = Magika()
    results = {}
    for path in dict.fromkeys(paths):  # unique, keeps order
        try:
            results[path] = describe(magika.identify_path(path))
        except Exception as exc:  # one broken path must not take down the rest
            results[path] = {"error": type(exc).__name__}

    json.dump(
        {
            "magika_version": _call(magika, "get_module_version"),
            "model": _call(magika, "get_model_name"),
            "results": results,
        },
        sys.stdout,
    )
    return 0


if __name__ == "__main__":
    sys.exit(main())
