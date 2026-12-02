"use strict";

/*
 * Bharat Explorer
 * Weather Recommendation Engine
 *
 * Rule-based weather analysis and travel recommendations.
 * Weather scores are planning indicators,
 * not official weather safety ratings.
 */

const WeatherEngine = (() => {

    // ==========================================
    // 1. WEATHER CONDITION DEFINITIONS
    // ==========================================

    const WEATHER_CODES = Object.freeze({

        0: ["☀️", "Clear Sky"],
        1: ["🌤️", "Mainly Clear"],
        2: ["⛅", "Partly Cloudy"],
        3: ["☁️", "Overcast"],

        45: ["🌫️", "Fog"],
        48: ["🌫️", "Depositing Rime Fog"],

        51: ["🌦️", "Light Drizzle"],
        53: ["🌦️", "Moderate Drizzle"],
        55: ["🌧️", "Dense Drizzle"],

        56: ["🌧️", "Light Freezing Drizzle"],
        57: ["🌧️", "Dense Freezing Drizzle"],

        61: ["🌧️", "Light Rain"],
        63: ["🌧️", "Moderate Rain"],
        65: ["🌧️", "Heavy Rain"],

        66: ["🌧️", "Light Freezing Rain"],
        67: ["🌧️", "Heavy Freezing Rain"],

        71: ["❄️", "Light Snow"],
        73: ["❄️", "Moderate Snow"],
        75: ["❄️", "Heavy Snow"],
        77: ["❄️", "Snow Grains"],

        80: ["🌦️", "Light Rain Showers"],
        81: ["🌧️", "Moderate Rain Showers"],
        82: ["🌧️", "Violent Rain Showers"],

        85: ["❄️", "Light Snow Showers"],
        86: ["❄️", "Heavy Snow Showers"],

        95: ["⛈️", "Thunderstorm"],
        96: ["⛈️", "Thunderstorm with Hail"],
        99: ["⛈️", "Thunderstorm with Heavy Hail"]

    });

    const THUNDERSTORM_CODES = [95, 96, 99];

    const HEAVY_RAIN_CODES = [65, 82];

    const FREEZING_CODES = [56, 57, 66, 67];

    const SNOW_CODES = [
        71, 73, 75, 77, 85, 86
    ];

    const RAIN_CODES = [
        51, 53, 55, 61, 63, 65,
        80, 81, 82
    ];

    const FOG_CODES = [45, 48];


    // ==========================================
    // 2. NUMERIC VALIDATION
    // ==========================================

    function validNumber(value, min, max) {

        return (
            typeof value === "number" &&
            Number.isFinite(value) &&
            value >= min &&
            value <= max
        );

    }


    // ==========================================
    // 3. COORDINATE VALIDATION
    // ==========================================

    function validateCoordinates(latitude, longitude) {

        return (
            validNumber(latitude, -90, 90) &&
            validNumber(longitude, -180, 180)
        );

    }


    // ==========================================
    // 4. WEATHER CODE INFORMATION
    // ==========================================

    function getWeatherInfo(code) {

        if (
            !Number.isInteger(code) ||
            !Object.prototype.hasOwnProperty.call(
                WEATHER_CODES,
                code
            )
        ) {

            return {
                icon: "🌡️",
                description: "Unknown Conditions",
                known: false
            };

        }

        const information = WEATHER_CODES[code];

        return {
            icon: information[0],
            description: information[1],
            known: true
        };

    }


    // ==========================================
    // 5. NORMALIZE WEATHER INPUT
    // ==========================================

    function normalizeWeather(input = {}) {

        if (
            input === null ||
            typeof input !== "object" ||
            Array.isArray(input)
        ) {

            input = {};

        }

        return {

            temperature: validNumber(
                input.temperature, -100, 70
            ) ? input.temperature : null,

            feelsLike: validNumber(
                input.feelsLike, -100, 100
            ) ? input.feelsLike : null,

            humidity: validNumber(
                input.humidity, 0, 100
            ) ? input.humidity : null,

            rainProbability: validNumber(
                input.rainProbability, 0, 100
            ) ? input.rainProbability : null,

            windSpeed: validNumber(
                input.windSpeed, 0, 500
            ) ? input.windSpeed : null,

            weatherCode: getWeatherInfo(
                input.weatherCode
            ).known ? input.weatherCode : null

        };

    }


    // ==========================================
    // 6. WEATHER SUITABILITY ANALYSIS
    // ==========================================

    function analyzeWeather(input) {

        const weather = normalizeWeather(input);

        const {
            temperature,
            feelsLike,
            humidity,
            rainProbability,
            windSpeed,
            weatherCode
        } = weather;


        // ======================================
        // IMPROVED TEMPERATURE RISK CALCULATION
        // ======================================

        // Consider both actual and feels-like
        // temperatures to avoid overlooking
        // extreme heat or cold.

        const availableTemperatures = [
            temperature,
            feelsLike
        ].filter(value => Number.isFinite(value));

        const hottestTemperature =
            availableTemperatures.length > 0
                ? Math.max(...availableTemperatures)
                : null;

        const coldestTemperature =
            availableTemperatures.length > 0
                ? Math.min(...availableTemperatures)
                : null;

        const effectiveTemperature =
            hottestTemperature === null
                ? null
                : hottestTemperature >= 40
                    ? hottestTemperature
                    : coldestTemperature <= 0
                        ? coldestTemperature
                        : hottestTemperature >= 35
                            ? hottestTemperature
                            : coldestTemperature <= 10
                                ? coldestTemperature
                                : hottestTemperature;


        let score = 100;

        let highRisk = false;

        let moderateRisk = false;

        const reasons = [];

        const precautions = [];

        const missingFields = [];

        const requiredFields = [
            "temperature",
            "rainProbability",
            "windSpeed",
            "weatherCode"
        ];

        requiredFields.forEach(field => {

            if (weather[field] === null) {

                missingFields.push(field);

            }

        });


        // Temperature analysis

        if (effectiveTemperature !== null) {

            if (effectiveTemperature >= 40) {

                score -= 40;
                highRisk = true;

                reasons.push("Very hot conditions");

                precautions.push(
                    "Avoid strenuous outdoor activities."
                );

                precautions.push(
                    "Stay hydrated and prefer cool indoor areas."
                );

            } else if (effectiveTemperature >= 35) {

                score -= 20;
                moderateRisk = true;

                reasons.push("Hot weather");

                precautions.push(
                    "Prefer morning or evening sightseeing."
                );

            } else if (effectiveTemperature <= 0) {

                score -= 35;
                highRisk = true;

                reasons.push("Freezing conditions");

                precautions.push(
                    "Avoid icy routes and check local advisories."
                );

            } else if (effectiveTemperature <= 10) {

                score -= 20;
                moderateRisk = true;

                reasons.push("Cold weather");

                precautions.push(
                    "Carry suitable warm clothing."
                );

            } else if (effectiveTemperature >= 30) {

                score -= 10;

                reasons.push("Warm conditions");

                precautions.push(
                    "Carry drinking water and sun protection."
                );

            }

        }


        // Rain probability analysis

        if (rainProbability !== null) {

            if (rainProbability >= 80) {

                score -= 30;
                moderateRisk = true;

                reasons.push(
                    "Very high probability of precipitation"
                );

                precautions.push(
                    "Keep indoor alternatives available."
                );

            } else if (rainProbability >= 60) {

                score -= 20;
                moderateRisk = true;

                reasons.push(
                    "High probability of precipitation"
                );

                precautions.push(
                    "Carry rain protection."
                );

            } else if (rainProbability >= 30) {

                score -= 10;

                reasons.push(
                    "Possible precipitation"
                );

                precautions.push(
                    "Keep your travel schedule flexible."
                );

            }

        }


        // Wind speed analysis

        if (windSpeed !== null) {

            if (windSpeed >= 50) {

                score -= 40;
                highRisk = true;

                reasons.push("Strong winds");

                precautions.push(
                    "Avoid exposed locations and water activities."
                );

            } else if (windSpeed >= 30) {

                score -= 20;
                moderateRisk = true;

                reasons.push("Windy conditions");

                precautions.push(
                    "Check local conditions before outdoor activities."
                );

            } else if (windSpeed >= 20) {

                score -= 5;

                reasons.push("Breezy conditions");

            }

        }


        // Humidity analysis

        if (
            humidity !== null &&
            humidity >= 85 &&
            temperature !== null &&
            temperature >= 30
        ) {

            score -= 10;

            reasons.push("Hot and humid conditions");

            precautions.push(
                "Take frequent rest breaks."
            );

        }


        // Weather code analysis

        if (THUNDERSTORM_CODES.includes(weatherCode)) {

            score -= 60;
            highRisk = true;

            reasons.push("Thunderstorm conditions");

            precautions.push(
                "Avoid exposed outdoor areas and water activities."
            );

            precautions.push(
                "Seek shelter in a substantial building."
            );

        } else if (
            HEAVY_RAIN_CODES.includes(weatherCode)
        ) {

            score -= 40;
            highRisk = true;

            reasons.push("Heavy rainfall");

            precautions.push(
                "Avoid flooded roads and low-lying areas."
            );

        } else if (
            FREEZING_CODES.includes(weatherCode)
        ) {

            score -= 40;
            highRisk = true;

            reasons.push("Freezing precipitation");

            precautions.push(
                "Avoid icy roads and exposed routes."
            );

        } else if (
            SNOW_CODES.includes(weatherCode)
        ) {

            score -= 25;
            moderateRisk = true;

            reasons.push("Snow conditions");

            precautions.push(
                "Check road accessibility and local advisories."
            );

        } else if (
            RAIN_CODES.includes(weatherCode)
        ) {

            score -= 15;
            moderateRisk = true;

            reasons.push("Rain or drizzle");

            precautions.push(
                "Consider sheltered sightseeing."
            );

        } else if (
            FOG_CODES.includes(weatherCode)
        ) {

            score -= 25;
            moderateRisk = true;

            reasons.push("Reduced visibility");

            precautions.push(
                "Allow extra travel time and avoid unnecessary driving."
            );

        }


        // ======================================
        // 7. FINAL SCORE AND RISK LEVEL
        // ======================================

        score = Math.max(0, Math.min(100, score));

        if (highRisk) {

            score = Math.min(score, 39);

        } else if (moderateRisk) {

            score = Math.min(score, 79);

        }

        let riskLevel;
        let suitability;
        let color;

        if (highRisk || score < 40) {

            riskLevel = "High";
            suitability = "Poor";
            color = "#dc3545";

        } else if (missingFields.length > 0) {

            riskLevel = "Unknown";
            suitability = "Insufficient Data";
            color = "#6c757d";

        } else if (moderateRisk || score < 80) {

            riskLevel = "Moderate";
            suitability = "Fair";
            color = "#e09f00";

        } else {

            riskLevel = "Low";
            suitability = "Favorable";
            color = "#198754";

        }

        if (missingFields.length > 0) {

            reasons.push(
                "Some required weather information is unavailable"
            );

            precautions.push(
                "Check updated weather information before travelling."
            );

        }

        if (reasons.length === 0) {

            reasons.push(
                "No major concerns detected by the planning rules"
            );

        }

        precautions.push(
            "Check official weather alerts and local conditions."
        );

        return {

            score: missingFields.length > 0
                ? null
                : score,

            riskLevel,
            suitability,
            color,

            condition: getWeatherInfo(weatherCode),

            reasons: [...new Set(reasons)],

            precautions: [...new Set(precautions)],

            missingFields,

            dataComplete: missingFields.length === 0,

            weather

        };

    }


    // ==========================================
    // 8. ACTIVITY RECOMMENDATIONS
    // ==========================================

    function recommendActivities(
        analysis,
        category = "Any"
    ) {

        const activities = {

            Beach: [
                "Beach sightseeing",
                "Coastal photography",
                "Coastal walking"
            ],

            Historical: [
                "Historical monument visits",
                "Heritage walks",
                "Cultural sightseeing"
            ],

            Nature: [
                "Garden visits",
                "Nature photography",
                "Nature walks"
            ],

            Religious: [
                "Temple visits",
                "Cultural exploration",
                "Religious heritage visits"
            ],

            "Hill Station": [
                "Scenic viewpoints",
                "Garden sightseeing",
                "Landscape photography"
            ],

            Adventure: [
                "Guided trekking",
                "Outdoor exploration",
                "Nature trails"
            ],

            Wildlife: [
                "Authorized wildlife tours",
                "Birdwatching",
                "Nature photography"
            ],

            Shopping: [
                "Local markets",
                "Handicraft shopping",
                "Souvenir shopping"
            ],

            Food: [
                "Local cuisine exploration",
                "Restaurant visits",
                "Traditional food experiences"
            ],

            Relaxation: [
                "Leisure sightseeing",
                "Relaxation activities",
                "Scenic photography"
            ],

            Any: [
                "Local sightseeing",
                "Cultural exploration",
                "Photography"
            ]

        };

        const indoorActivities = [
            "Museum visits",
            "Indoor cultural attractions",
            "Local cuisine experiences",
            "Indoor shopping"
        ];

        if (
            !analysis ||
            analysis.riskLevel === "Unknown"
        ) {

            return {

                preferred: [
                    "Check updated weather information"
                ],

                alternatives: indoorActivities,

                avoid: [
                    "Unverified weather-sensitive activities"
                ],

                message:
                    "Weather data is insufficient for outdoor recommendations."

            };

        }

        if (analysis.riskLevel === "High") {

            return {

                preferred: [
                    "Remain in a safe sheltered location",
                    "Postpone weather-sensitive travel"
                ],

                alternatives: [],

                avoid: [
                    "Trekking",
                    "Swimming",
                    "Water sports",
                    "Exposed outdoor activities"
                ],

                message:
                    "Consider postponing outdoor travel and follow official advisories."

            };

        }

        const selectedActivities =
            Object.prototype.hasOwnProperty.call(
                activities,
                category
            )
                ? activities[category]
                : activities.Any;

        if (analysis.riskLevel === "Moderate") {

            return {

                preferred: indoorActivities,

                alternatives: [
                    "Short sheltered sightseeing if local conditions permit"
                ],

                avoid: [
                    "Strenuous outdoor activities",
                    "Weather-sensitive adventure activities"
                ],

                message:
                    "Prefer flexible or sheltered travel plans."

            };

        }

        return {

            preferred: [...selectedActivities],

            alternatives: indoorActivities,

            avoid: [],

            message:
                "Conditions appear favorable under the planning rules. Verify local safety and activity availability."

        };

    }


    // ==========================================
    // 9. DAILY FORECAST ANALYSIS
    // ==========================================

    function analyzeDailyForecast(
        daily,
        category = "Any"
    ) {

        if (
            !daily ||
            !Array.isArray(daily.time)
        ) {

            return [];

        }

        const getDailyValue = (field, index) => {

            return Array.isArray(daily[field])
                ? daily[field][index] ?? null
                : null;

        };

        return daily.time.map((date, index) => {

            const maxTemperature = getDailyValue(
                "temperature_2m_max",
                index
            );

            const minTemperature = getDailyValue(
                "temperature_2m_min",
                index
            );

            const apparentMax = getDailyValue(
                "apparent_temperature_max",
                index
            );

            const apparentMin = getDailyValue(
                "apparent_temperature_min",
                index
            );

            const baseWeather = {

                rainProbability: getDailyValue(
                    "precipitation_probability_max",
                    index
                ),

                windSpeed: getDailyValue(
                    "wind_speed_10m_max",
                    index
                ),

                weatherCode: getDailyValue(
                    "weather_code",
                    index
                )

            };

            // Evaluate both daytime heat
            // and minimum temperature.

            const hotAnalysis = analyzeWeather({

                ...baseWeather,

                temperature: maxTemperature,

                feelsLike: apparentMax

            });

            const coldAnalysis = analyzeWeather({

                ...baseWeather,

                temperature: minTemperature,

                feelsLike: apparentMin

            });

            const riskPriority = {
                High: 4,
                Unknown: 3,
                Moderate: 2,
                Low: 1
            };

            let analysis;

            if (
                riskPriority[hotAnalysis.riskLevel] >
                riskPriority[coldAnalysis.riskLevel]
            ) {

                analysis = hotAnalysis;

            } else if (
                riskPriority[coldAnalysis.riskLevel] >
                riskPriority[hotAnalysis.riskLevel]
            ) {

                analysis = coldAnalysis;

            } else {

                analysis =
                    (hotAnalysis.score ?? 0) <=
                    (coldAnalysis.score ?? 0)
                        ? hotAnalysis
                        : coldAnalysis;

            }

            const missingFields = [
                ...new Set([
                    ...hotAnalysis.missingFields,
                    ...coldAnalysis.missingFields
                ])
            ];

            analysis = {

                ...analysis,

                score: missingFields.length > 0
                    ? null
                    : analysis.score,

                dataComplete:
                    missingFields.length === 0,

                missingFields,

                reasons: [
                    ...new Set([
                        ...hotAnalysis.reasons,
                        ...coldAnalysis.reasons
                    ])
                ],

                precautions: [
                    ...new Set([
                        ...hotAnalysis.precautions,
                        ...coldAnalysis.precautions
                    ])
                ]

            };

            return {

                date,

                maxTemperature,

                minTemperature,

                rainProbability:
                    baseWeather.rainProbability,

                windSpeed:
                    baseWeather.windSpeed,

                analysis,

                activities: recommendActivities(
                    analysis,
                    category
                )

            };

        });

    }


    // ==========================================
    // 10. SELECT FAVORABLE TRAVEL DAYS
    // ==========================================

    function getBestTravelDays(forecast) {

        if (!Array.isArray(forecast)) {

            return [];

        }

        return forecast

            .filter(day =>
                day &&
                day.analysis &&
                day.analysis.dataComplete &&
                Number.isFinite(day.analysis.score) &&
                day.analysis.riskLevel === "Low"
            )

            .sort((a, b) =>
                b.analysis.score - a.analysis.score ||
                String(a.date).localeCompare(String(b.date))
            );

    }


    // ==========================================
    // 11. PUBLIC ENGINE FUNCTIONS
    // ==========================================

    return Object.freeze({

        validateCoordinates,

        getWeatherInfo,

        normalizeWeather,

        analyzeWeather,

        recommendActivities,

        analyzeDailyForecast,

        getBestTravelDays

    });

})();


// Support browser integration.

if (typeof window !== "undefined") {

    window.WeatherEngine = WeatherEngine;

}


// Support Node.js testing.

if (
    typeof module !== "undefined" &&
    module.exports
) {

    module.exports = WeatherEngine;

}