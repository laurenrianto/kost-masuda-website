# -*- coding: utf-8 -*-
"""Membuat latar mesh gradient: putih di tengah, biru kanan atas, teal kiri bawah."""
import numpy as np
from PIL import Image, ImageFilter

W, H = 1920, 1080
yy, xx = np.mgrid[0:H, 0:W].astype(np.float32)
nx = xx / W
ny = yy / H

img = np.full((H, W, 3), 255.0, dtype=np.float32)

def blob(cx, cy, rx, ry, color, strength):
    """Sapuan radial lembut."""
    d = np.sqrt(((nx - cx) / rx) ** 2 + ((ny - cy) / ry) ** 2)
    w = np.clip(1.0 - d, 0.0, 1.0) ** 1.6
    w = (w * strength)[..., None]
    return img * (1 - w) + np.array(color, dtype=np.float32) * w

img = blob(0.88, 0.06, 0.62, 0.55, (0xC2, 0xD8, 0xFF), 0.95)   # biru kanan atas
img = blob(0.04, 0.98, 0.70, 0.62, (0xBE, 0xF0, 0xE4), 0.92)   # teal kiri bawah
img = blob(0.16, 0.10, 0.42, 0.40, (0xE2, 0xDE, 0xFF), 0.55)   # lavender kiri atas
img = blob(0.52, 0.46, 0.46, 0.44, (0xFF, 0xFF, 0xFF), 0.85)   # cahaya tengah
img = blob(0.98, 0.62, 0.34, 0.30, (0xDC, 0xEA, 0xFF), 0.70)   # biru kanan bawah

img = np.clip(img, 0, 255).astype(np.uint8)
out = Image.fromarray(img, "RGB").filter(ImageFilter.GaussianBlur(28))
out.save("assets/bg-mesh.png", optimize=True)
print("tersimpan: assets/bg-mesh.png", out.size)
