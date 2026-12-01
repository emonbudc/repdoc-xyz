plugins {
    id("com.android.application")
}

android {
    namespace = "app.repdoc"
    compileSdk = 35

    defaultConfig {
        applicationId = "app.repdoc"
        minSdk = 24
        targetSdk = 35
        versionCode = 2
        versionName = "1.1.0"
    }

    signingConfigs {
        create("release") {
            // Credentials come from the environment only — never from the repo:
            // REPDOC_KEYSTORE_FILE / REPDOC_KEYSTORE_PASSWORD / REPDOC_KEY_ALIAS / REPDOC_KEY_PASSWORD
            val ksFile = System.getenv("REPDOC_KEYSTORE_FILE")
            if (ksFile != null) {
                storeFile = file(ksFile)
                storePassword = System.getenv("REPDOC_KEYSTORE_PASSWORD")
                keyAlias = System.getenv("REPDOC_KEY_ALIAS") ?: "repdoc"
                keyPassword = System.getenv("REPDOC_KEY_PASSWORD")
            }
        }
    }

    buildTypes {
        release {
            isMinifyEnabled = false
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
            if (System.getenv("REPDOC_KEYSTORE_FILE") != null) {
                signingConfig = signingConfigs.getByName("release")
            }
        }
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    buildFeatures {
        buildConfig = true
    }
}

dependencies {
    implementation(platform("org.jetbrains.kotlin:kotlin-bom:1.8.22"))
    implementation("androidx.appcompat:appcompat:1.7.0")
    implementation("androidx.core:core:1.13.1")
    implementation("androidx.swiperefreshlayout:swiperefreshlayout:1.1.0")
    implementation("androidx.webkit:webkit:1.12.1")
}
