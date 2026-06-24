from flask import Flask, request, jsonify
from tensorflow.keras.models import load_model
from tensorflow.keras.applications.mobilenet_v3 import preprocess_input as preprocess_mb
from tensorflow.keras.applications.resnet50 import preprocess_input as preprocess_rn
from PIL import Image
import numpy as np
import json
import os
import time

app = Flask(__name__)

# Load model
MODEL_MB_PATH = "MobilenetV3-Large.keras"
MODEL_RN_PATH = "ResNet-50.keras"
CLASS_INDICES_PATH = "class_indices.json"

print("Loading models...")
model_mb = load_model(MODEL_MB_PATH)
model_rn = load_model(MODEL_RN_PATH)
print("Models loaded.")


def get_model_metadata(model, path, name):
    """Kumpulkan informasi statis model untuk keperluan perbandingan di sisi frontend."""
    file_size_mb = None
    try:
        file_size_mb = round(os.path.getsize(path) / (1024 * 1024), 2)
    except OSError:
        pass

    return {
        "name": name,
        "params": int(model.count_params()),
        "file_size_mb": file_size_mb,
    }


model_mb_meta = get_model_metadata(model_mb, MODEL_MB_PATH, "MobileNetV3Large")
model_rn_meta = get_model_metadata(model_rn, MODEL_RN_PATH, "ResNet50")

# Load mapping index -> label (misal: 0 -> "anorganik", 1 -> "organik")
with open(CLASS_INDICES_PATH, "r") as f:
    idx_to_class = json.load(f)

IMG_SIZE = (224, 224)


def prepare_image(image_file, model_type="mobilenet"):
    # Buka gambar
    img = Image.open(image_file).convert("RGB")
    img = img.resize(IMG_SIZE)

    x = np.array(img, dtype=np.float32)
    x = np.expand_dims(x, axis=0)

    # Preprocess sesuai arsitektur
    if model_type == "mobilenet":
        x = preprocess_mb(x)
    else:  # "resnet"
        x = preprocess_rn(x)

    return x


def predict_image(model, x):
    start = time.time()
    preds = model.predict(x)
    end = time.time()

    prob = float(np.max(preds))
    class_idx = int(np.argmax(preds))

    label = idx_to_class.get(str(class_idx)) or idx_to_class.get(class_idx) or "unknown"
    inference_time_ms = round((end - start) * 1000.0, 2)

    return label, prob, inference_time_ms


@app.route("/predict/mobilenet", methods=["POST"])
def predict_mobilenet():
    if "image" not in request.files:
        return jsonify({"error": "No image file found. Use form-data with key 'image'."}), 400

    file = request.files["image"]
    if file.filename == "":
        return jsonify({"error": "Empty filename."}), 400

    x = prepare_image(file, model_type="mobilenet")
    label, prob, infer_ms = predict_image(model_mb, x)

    return jsonify({
        "model": "MobileNetV3Large",
        "predicted_class": label,
        "confidence": prob,
        "inference_time_ms": infer_ms,
        "model_metadata": model_mb_meta,
    })


@app.route("/predict/resnet", methods=["POST"])
def predict_resnet():
    if "image" not in request.files:
        return jsonify({"error": "No image file found. Use form-data with key 'image'."}), 400

    file = request.files["image"]
    if file.filename == "":
        return jsonify({"error": "Empty filename."}), 400

    x = prepare_image(file, model_type="resnet")
    label, prob, infer_ms = predict_image(model_rn, x)

    return jsonify({
        "model": "ResNet50",
        "predicted_class": label,
        "confidence": prob,
        "inference_time_ms": infer_ms,
        "model_metadata": model_rn_meta,
    })


# Endpoint sederhana test server
@app.route("/", methods=["GET"])
def index():
    return jsonify({"message": "Trash classification API is running."})


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5005)