# Random Image Showcase

A fully customizable PHP image randomizer that displays artwork with automatic artist credit overlays — perfect for BBCode signatures, forums, or personal flair pages. Built for learning, fun, and creative freedom with zero external libraries.

---

## Features

-  Random image selection from a folder
-  Auto-resizes to fixed dimensions
-  Transparent PNG output (preserves alpha)
-  Animated GIF support (served untouched)
-  Custom artist credit overlay using a TTF font
-  Smart PNG caching for faster loading
-  Fully configurable via `settings.php`
-  Adjustable font color, shadow color, size, angle, padding, and position
-  Built with pure PHP, no dependencies
-  Project is ready to go with an example image set and fallback
-  Easy to expand (glow effects, filters, overlays coming soon)

---

## Folder Structure

- /images/ # Your artwork files go here
- /fallback_images/ # A single fallback image used if no art is found
- /fonts/ # Your TTF font(s)
- /cache/ # Automatically generated for cached output
- settings.php # Customize dimensions, text style, image folders, etc.
- random-art.php # Main script to call in your BBCode or embed


---

## How It Works

1. Picks a **random image** from the `/images` folder.
2. Extracts **artist credit** from the filename using a `__` delimiter (e.g. `example__stars.png` → `"example"`).
3. Detects if the image is a GIF:
   - If yes → Serves the **original animated GIF**
   - If no → Resizes, centers, and overlays the artist name using a TTF font.
4. Saves the result as a **transparent PNG** in `/cache/` to improve speed.
5. Outputs the final image ready for BBCode!

---

##  How to Install (Beginner-Friendly)

### 1.  Download the Project
- If you don't see a green 'Code' button click the repo name random-art-showcase.
- Click the green `Code` button → `Download ZIP`
- Right click the zipped folder and go to 7-zip. Click extract to "random-art-showcase" 

### 2.  Create a Free Host Account
- Go to [InfinityFree](https://infinityfree.net)
- Sign up and click create account and choose free (e.g. `yourname.infinityfreeapp.com`) (yourname being whatever you name that particular account/domain)

### 3.  Upload Files
- Go to **File Manager** or connect via FTP.
- Upload all extracted files and folders (maintaining structure!)
- Your files should be arranged like:

- /htdocs/
- ├── random-art.php
- ├── /images/
- ├── /fallback_images/
- ├── /fonts/
- └── settings.php

settings.php and random-art.php should be the only files directly in the htdocs folder. (you can delete anything else)
Don't worry about the cache folder it will automatically be created
you can create a file called error.log to log errors useful for debugging

### 4. Add Your Images

####  Naming Format:
Use `ArtistName__filename.png`  
**Example:**
- `Fred__sunrise.png`
- `Nick__waves.webp`

 The part **before the `__`** is shown as the artist credit. (It is a double underscore)

---

## BBCode Example

Use this in your forum signature or wherever BBCode is supported:

[img]http s://yourdomain.infinityfreeapp.com/random-art.php/image.png[/img]

Just remove the space and put your domain/acocount name into yourdomain and it will be ready to put into BBCode on sites that support it.

 GIFs will animate, PNGs will show with credit overlay.


---

## Customization via `settings.php` (Do not edit here as they will not do anything)

> Do not edit these in the README — edit your actual `settings.php` file.

```php
return [
    'image_folder'    => __DIR__ . '/../images/',
    'fallback_folder' => __DIR__ . '/../fallback_images/',
    'fallback_image'  => __DIR__ . '/../fallback_images/artistname__fallback.png',
    'font_path'       => __DIR__ . '/../fonts/OpenSans-Regular.ttf',
    'output_width'    => 300,
    'output_height'   => 300,
    'font_size'       => 12,
    'text_padding'    => 10,
    'text_angle'      => 0,
    'text_position'   => 'bottom-left',
    'cache_ttl'       => 900,
    'fallback_credit' => '',
    'delimiter'       => '__',
    'font_color'      => [255, 255, 255],
    'shadow_color'    => [0, 0, 0],
];
```

---

## Clean-Up & Tips

- Don't upload unnecessary files (like `.zip`, `.git`, `.DS_Store`)  
- Make sure `/cache/` is writable — it will auto-create if missing  
- Rename `random-art.php` if you want, just update your links  
- To test the fallback, temporarily rename your `/images/` folder  
- You can log PHP errors by creating a writable `error.log` file in `/htdocs/`

---

## Artist Credits

This script automatically gives credit based on the image filename.  
Use your own art, or collaborate and credit friends!

---

## Author

**Made by Dylan Norris**  
This project was built to teach, inspire, and be remixable.

---

## Coming Soon

- Glow effects  
- Stroke outlines  
- Auto drop shadows  
- Custom text box styles  
- Rotation or animation presets  
- Drag & drop image uploader

---

## License

This project is licensed under the **MIT License**.

**Font:** [Open Sans](https://fonts.google.com/specimen/Open+Sans)  
**Example Images:** [www.Pexels.com](https://www.pexels.com/)
