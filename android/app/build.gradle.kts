plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
}

import java.util.Properties

val keystorePropsFile = rootProject.file("keystore.properties")
val keystoreProps = Properties()
if (keystorePropsFile.exists()) {
    keystorePropsFile.inputStream().use { keystoreProps.load(it) }
}

android {
    namespace = "com.urca.petrofleet.worker"
    compileSdk = 34

    defaultConfig {
        applicationId = "com.urca.petrofleet.worker"
        minSdk = 24
        targetSdk = 34
        versionCode = 4
        versionName = "1.3.0"

        testInstrumentationRunner = "androidx.test.runner.AndroidJUnitRunner"
    }

    flavorDimensions += "kind"
    productFlavors {
        create("worker") {
            dimension = "kind"
            applicationId = "com.urca.petrofleet.worker"
            resValue("string", "app_name", "PETROFLEET عامل")
            resValue("string", "login_app_label", "تطبيق العامل")
            resValue("string", "login_username_hint", "worker أو attendant_tagamoa")
            buildConfigField("String", "APP_KIND", "\"worker\"")
        }
        create("manager") {
            dimension = "kind"
            applicationId = "com.urca.petrofleet.manager"
            resValue("string", "app_name", "PETROFLEET مدير")
            resValue("string", "login_app_label", "تطبيق المدير")
            resValue("string", "login_username_hint", "station_admin أو admin")
            buildConfigField("String", "APP_KIND", "\"manager\"")
        }
        create("company") {
            dimension = "kind"
            applicationId = "com.urca.petrofleet.company"
            resValue("string", "app_name", "PETROFLEET مدير الشركة")
            resValue("string", "login_app_label", "تطبيق مدير الشركة")
            resValue("string", "login_username_hint", "alnoor_admin")
            buildConfigField("String", "APP_KIND", "\"company\"")
        }
        create("unified") {
            dimension = "kind"
            applicationId = "com.urca.petrofleet.app"
            resValue("string", "app_name", "PETROFLEET")
            resValue("string", "login_app_label", "تطبيق PetroFleet الموحّد")
            resValue("string", "login_username_hint", "اسم المستخدم (عامل / مدير / شركة)")
            buildConfigField("String", "APP_KIND", "\"all\"")
        }
    }

    signingConfigs {
        create("release") {
            val storePath = keystoreProps.getProperty("storeFile")
            if (!storePath.isNullOrBlank()) {
                storeFile = file(storePath)
                storePassword = keystoreProps.getProperty("storePassword")
                keyAlias = keystoreProps.getProperty("keyAlias")
                keyPassword = keystoreProps.getProperty("keyPassword")
            }
        }
    }

    buildTypes {
        release {
            isMinifyEnabled = true
            isShrinkResources = true
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
            if (!keystoreProps.getProperty("storeFile").isNullOrBlank()) {
                signingConfig = signingConfigs.getByName("release")
            }
        }
        debug {
            applicationIdSuffix = ".debug"
            versionNameSuffix = "-debug"
        }
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = "17"
    }

    buildFeatures {
        buildConfig = true
    }
}

dependencies {
    implementation("androidx.core:core-ktx:1.12.0")
    implementation("androidx.appcompat:appcompat:1.6.1")
    implementation("androidx.activity:activity-ktx:1.8.0")
    implementation("com.journeyapps:zxing-android-embedded:4.3.0")
}
