import { useState } from "react";
import {
  X,
  MapPin,
  Navigation,
  Clock,
  Users,
  Briefcase,
  CreditCard,
  Calendar,
  Phone,
  Mail,
  ChevronRight,
  ChevronLeft,
  Check,
  Car,
  DollarSign,
} from "lucide-react";

export default function MultiStepBookingForm() {
  const [showModal, setShowModal] = useState(false);
  const [currentStep, setCurrentStep] = useState(1);
  const [formData, setFormData] = useState({
    // Step 1: Itinéraire
    pickup: "",
    destination: "",
    pickupDetails: "",
    destinationDetails: "",
    
    // Step 2: Date et heure
    bookingType: "now",
    date: "",
    time: "",
    
    // Step 3: Détails du voyage
    passengers: "1",
    luggage: "0",
    vehicleType: "standard",
    specialRequests: "",
    
    // Step 4: Informations passager
    fullName: "",
    phone: "",
    email: "",
    
    // Step 5: Paiement
    paymentMethod: "cash",
  });

  const totalSteps = 5;

  const vehicleTypes = [
    {
      id: "standard",
      name: "Standard",
      description: "Voiture confortable pour 4 passagers",
      price: "2,500 FCFA",
      icon: Car,
    },
    {
      id: "premium",
      name: "Premium",
      description: "Véhicule haut de gamme, climatisé",
      price: "4,500 FCFA",
      icon: Car,
    },
    {
      id: "van",
      name: "Van",
      description: "Pour groupes jusqu'à 7 passagers",
      price: "6,000 FCFA",
      icon: Car,
    },
  ];

  const handleInputChange = (field: string, value: string) => {
    setFormData({ ...formData, [field]: value });
  };

  const nextStep = () => {
    if (currentStep < totalSteps) {
      setCurrentStep(currentStep + 1);
    }
  };

  const prevStep = () => {
    if (currentStep > 1) {
      setCurrentStep(currentStep - 1);
    }
  };

  const handleSubmit = () => {
    console.log("Réservation confirmée:", formData);
    setShowModal(false);
    setCurrentStep(1);
  };

  const renderStepContent = () => {
    switch (currentStep) {
      case 1:
        return (
          <div className="space-y-5">
            <div>
              <h3 className="text-xl font-bold text-slate-900 mb-2">
                Définir l'itinéraire
              </h3>
              <p className="text-sm text-slate-600">
                D'où partez-vous et où allez-vous ?
              </p>
            </div>

            <div className="space-y-4">
              <div className="space-y-2">
                <label className="text-sm font-semibold text-slate-700 flex items-center gap-2">
                  <Navigation className="w-4 h-4 text-blue-500" />
                  Point de départ
                </label>
                <input
                  type="text"
                  placeholder="Ex: Yaoundé Centre, Tsinga..."
                  value={formData.pickup}
                  onChange={(e) => handleInputChange("pickup", e.target.value)}
                  className="w-full px-4 py-3.5 rounded-xl border-2 border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 outline-none transition-all"
                />
                <input
                  type="text"
                  placeholder="Détails (bâtiment, point de repère...)"
                  value={formData.pickupDetails}
                  onChange={(e) => handleInputChange("pickupDetails", e.target.value)}
                  className="w-full px-4 py-3 rounded-lg border border-slate-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none text-sm"
                />
              </div>

              <div className="relative py-2">
                <div className="absolute left-0 top-1/2 transform -translate-y-1/2 w-8 h-0.5 bg-slate-300"></div>
              </div>

              <div className="space-y-2">
                <label className="text-sm font-semibold text-slate-700 flex items-center gap-2">
                  <MapPin className="w-4 h-4 text-amber-500" />
                  Destination
                </label>
                <input
                  type="text"
                  placeholder="Ex: Bastos, Omnisport..."
                  value={formData.destination}
                  onChange={(e) => handleInputChange("destination", e.target.value)}
                  className="w-full px-4 py-3.5 rounded-xl border-2 border-slate-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-100 outline-none transition-all"
                />
                <input
                  type="text"
                  placeholder="Détails (bâtiment, point de repère...)"
                  value={formData.destinationDetails}
                  onChange={(e) => handleInputChange("destinationDetails", e.target.value)}
                  className="w-full px-4 py-3 rounded-lg border border-slate-200 focus:border-amber-500 focus:ring-2 focus:ring-amber-100 outline-none text-sm"
                />
              </div>
            </div>
          </div>
        );

      case 2:
        return (
          <div className="space-y-5">
            <div>
              <h3 className="text-xl font-bold text-slate-900 mb-2">
                Quand souhaitez-vous partir ?
              </h3>
              <p className="text-sm text-slate-600">
                Choisissez votre horaire de départ
              </p>
            </div>

            <div className="space-y-4">
              <div className="grid grid-cols-2 gap-3">
                <button
                  onClick={() => handleInputChange("bookingType", "now")}
                  className={`p-4 rounded-xl border-2 transition-all ${
                    formData.bookingType === "now"
                      ? "border-blue-500 bg-blue-50"
                      : "border-slate-200 hover:border-slate-300"
                  }`}
                >
                  <Clock className={`w-6 h-6 mx-auto mb-2 ${
                    formData.bookingType === "now" ? "text-blue-500" : "text-slate-400"
                  }`} />
                  <p className="font-semibold text-slate-900 text-sm">Maintenant</p>
                  <p className="text-xs text-slate-600 mt-1">Départ immédiat</p>
                </button>

                <button
                  onClick={() => handleInputChange("bookingType", "scheduled")}
                  className={`p-4 rounded-xl border-2 transition-all ${
                    formData.bookingType === "scheduled"
                      ? "border-amber-500 bg-amber-50"
                      : "border-slate-200 hover:border-slate-300"
                  }`}
                >
                  <Calendar className={`w-6 h-6 mx-auto mb-2 ${
                    formData.bookingType === "scheduled" ? "text-amber-500" : "text-slate-400"
                  }`} />
                  <p className="font-semibold text-slate-900 text-sm">Programmer</p>
                  <p className="text-xs text-slate-600 mt-1">Choisir date/heure</p>
                </button>
              </div>

              {formData.bookingType === "scheduled" && (
                <div className="space-y-4 animate-in fade-in duration-300">
                  <div className="space-y-2">
                    <label className="text-sm font-semibold text-slate-700">
                      Date de départ
                    </label>
                    <input
                      type="date"
                      value={formData.date}
                      onChange={(e) => handleInputChange("date", e.target.value)}
                      className="w-full px-4 py-3.5 rounded-xl border-2 border-slate-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-100 outline-none"
                    />
                  </div>

                  <div className="space-y-2">
                    <label className="text-sm font-semibold text-slate-700">
                      Heure de départ
                    </label>
                    <input
                      type="time"
                      value={formData.time}
                      onChange={(e) => handleInputChange("time", e.target.value)}
                      className="w-full px-4 py-3.5 rounded-xl border-2 border-slate-200 focus:border-amber-500 focus:ring-4 focus:ring-amber-100 outline-none"
                    />
                  </div>
                </div>
              )}
            </div>
          </div>
        );

      case 3:
        return (
          <div className="space-y-5">
            <div>
              <h3 className="text-xl font-bold text-slate-900 mb-2">
                Détails du voyage
              </h3>
              <p className="text-sm text-slate-600">
                Informations sur les passagers et le véhicule
              </p>
            </div>

            <div className="space-y-4">
              <div className="grid grid-cols-2 gap-4">
                <div className="space-y-2">
                  <label className="text-sm font-semibold text-slate-700 flex items-center gap-2">
                    <Users className="w-4 h-4" />
                    Passagers
                  </label>
                  <select
                    value={formData.passengers}
                    onChange={(e) => handleInputChange("passengers", e.target.value)}
                    className="w-full px-4 py-3.5 rounded-xl border-2 border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 outline-none"
                  >
                    <option value="1">1 passager</option>
                    <option value="2">2 passagers</option>
                    <option value="3">3 passagers</option>
                    <option value="4">4 passagers</option>
                    <option value="5">5+ passagers</option>
                  </select>
                </div>

                <div className="space-y-2">
                  <label className="text-sm font-semibold text-slate-700 flex items-center gap-2">
                    <Briefcase className="w-4 h-4" />
                    Bagages
                  </label>
                  <select
                    value={formData.luggage}
                    onChange={(e) => handleInputChange("luggage", e.target.value)}
                    className="w-full px-4 py-3.5 rounded-xl border-2 border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 outline-none"
                  >
                    <option value="0">Aucun</option>
                    <option value="1">1 bagage</option>
                    <option value="2">2 bagages</option>
                    <option value="3">3+ bagages</option>
                  </select>
                </div>
              </div>

              <div className="space-y-3">
                <label className="text-sm font-semibold text-slate-700">
                  Type de véhicule
                </label>
                <div className="space-y-3">
                  {vehicleTypes.map((vehicle) => (
                    <button
                      key={vehicle.id}
                      onClick={() => handleInputChange("vehicleType", vehicle.id)}
                      className={`w-full p-4 rounded-xl border-2 transition-all text-left ${
                        formData.vehicleType === vehicle.id
                          ? "border-blue-500 bg-blue-50"
                          : "border-slate-200 hover:border-slate-300"
                      }`}
                    >
                      <div className="flex items-center justify-between">
                        <div className="flex items-center gap-3">
                          <div className={`w-10 h-10 rounded-lg flex items-center justify-center ${
                            formData.vehicleType === vehicle.id
                              ? "bg-blue-100"
                              : "bg-slate-100"
                          }`}>
                            <vehicle.icon className={`w-5 h-5 ${
                              formData.vehicleType === vehicle.id
                                ? "text-blue-600"
                                : "text-slate-600"
                            }`} />
                          </div>
                          <div>
                            <p className="font-semibold text-slate-900">{vehicle.name}</p>
                            <p className="text-xs text-slate-600">{vehicle.description}</p>
                          </div>
                        </div>
                        <div className="text-right">
                          <p className="font-bold text-slate-900">{vehicle.price}</p>
                          <p className="text-xs text-slate-600">estimé</p>
                        </div>
                      </div>
                    </button>
                  ))}
                </div>
              </div>

              <div className="space-y-2">
                <label className="text-sm font-semibold text-slate-700">
                  Demandes spéciales (optionnel)
                </label>
                <textarea
                  placeholder="Ex: Climatisation, siège bébé, arrêt en cours de route..."
                  value={formData.specialRequests}
                  onChange={(e) => handleInputChange("specialRequests", e.target.value)}
                  rows={3}
                  className="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 outline-none resize-none"
                />
              </div>
            </div>
          </div>
        );

      case 4:
        return (
          <div className="space-y-5">
            <div>
              <h3 className="text-xl font-bold text-slate-900 mb-2">
                Informations du passager
              </h3>
              <p className="text-sm text-slate-600">
                Pour confirmer votre réservation
              </p>
            </div>

            <div className="space-y-4">
              <div className="space-y-2">
                <label className="text-sm font-semibold text-slate-700">
                  Nom complet
                </label>
                <input
                  type="text"
                  placeholder="Ex: Jean Dupont"
                  value={formData.fullName}
                  onChange={(e) => handleInputChange("fullName", e.target.value)}
                  className="w-full px-4 py-3.5 rounded-xl border-2 border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 outline-none"
                />
              </div>

              <div className="space-y-2">
                <label className="text-sm font-semibold text-slate-700 flex items-center gap-2">
                  <Phone className="w-4 h-4" />
                  Numéro de téléphone
                </label>
                <input
                  type="tel"
                  placeholder="Ex: +237 6 XX XX XX XX"
                  value={formData.phone}
                  onChange={(e) => handleInputChange("phone", e.target.value)}
                  className="w-full px-4 py-3.5 rounded-xl border-2 border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 outline-none"
                />
                <p className="text-xs text-slate-500">
                  Le chauffeur vous contactera sur ce numéro
                </p>
              </div>

              <div className="space-y-2">
                <label className="text-sm font-semibold text-slate-700 flex items-center gap-2">
                  <Mail className="w-4 h-4" />
                  Email (optionnel)
                </label>
                <input
                  type="email"
                  placeholder="exemple@email.com"
                  value={formData.email}
                  onChange={(e) => handleInputChange("email", e.target.value)}
                  className="w-full px-4 py-3.5 rounded-xl border-2 border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 outline-none"
                />
                <p className="text-xs text-slate-500">
                  Pour recevoir la confirmation par email
                </p>
              </div>
            </div>
          </div>
        );

      case 5:
        return (
          <div className="space-y-5">
            <div>
              <h3 className="text-xl font-bold text-slate-900 mb-2">
                Récapitulatif et paiement
              </h3>
              <p className="text-sm text-slate-600">
                Vérifiez vos informations avant de confirmer
              </p>
            </div>

            <div className="bg-slate-50 rounded-xl p-4 space-y-3">
              <div className="flex items-start gap-3">
                <Navigation className="w-5 h-5 text-blue-500 mt-0.5" />
                <div className="flex-1">
                  <p className="text-xs text-slate-600 mb-1">Départ</p>
                  <p className="font-semibold text-slate-900">{formData.pickup || "Non défini"}</p>
                  {formData.pickupDetails && (
                    <p className="text-sm text-slate-600">{formData.pickupDetails}</p>
                  )}
                </div>
              </div>

              <div className="flex items-start gap-3">
                <MapPin className="w-5 h-5 text-amber-500 mt-0.5" />
                <div className="flex-1">
                  <p className="text-xs text-slate-600 mb-1">Destination</p>
                  <p className="font-semibold text-slate-900">{formData.destination || "Non défini"}</p>
                  {formData.destinationDetails && (
                    <p className="text-sm text-slate-600">{formData.destinationDetails}</p>
                  )}
                </div>
              </div>

              <div className="border-t border-slate-200 pt-3 space-y-2 text-sm">
                <div className="flex justify-between">
                  <span className="text-slate-600">Horaire:</span>
                  <span className="font-medium text-slate-900">
                    {formData.bookingType === "now" 
                      ? "Maintenant" 
                      : `${formData.date} à ${formData.time}`}
                  </span>
                </div>
                <div className="flex justify-between">
                  <span className="text-slate-600">Passagers:</span>
                  <span className="font-medium text-slate-900">{formData.passengers}</span>
                </div>
                <div className="flex justify-between">
                  <span className="text-slate-600">Véhicule:</span>
                  <span className="font-medium text-slate-900">
                    {vehicleTypes.find(v => v.id === formData.vehicleType)?.name}
                  </span>
                </div>
                <div className="flex justify-between">
                  <span className="text-slate-600">Contact:</span>
                  <span className="font-medium text-slate-900">{formData.phone || "Non défini"}</span>
                </div>
              </div>
            </div>

            <div className="space-y-3">
              <label className="text-sm font-semibold text-slate-700 flex items-center gap-2">
                <CreditCard className="w-4 h-4" />
                Mode de paiement
              </label>
              <div className="space-y-3">
                <button
                  onClick={() => handleInputChange("paymentMethod", "cash")}
                  className={`w-full p-4 rounded-xl border-2 transition-all text-left ${
                    formData.paymentMethod === "cash"
                      ? "border-green-500 bg-green-50"
                      : "border-slate-200 hover:border-slate-300"
                  }`}
                >
                  <div className="flex items-center justify-between">
                    <div>
                      <p className="font-semibold text-slate-900">Espèces</p>
                      <p className="text-xs text-slate-600">Payer le chauffeur directement</p>
                    </div>
                    <DollarSign className={`w-5 h-5 ${
                      formData.paymentMethod === "cash" ? "text-green-600" : "text-slate-400"
                    }`} />
                  </div>
                </button>

                <button
                  onClick={() => handleInputChange("paymentMethod", "mobile")}
                  className={`w-full p-4 rounded-xl border-2 transition-all text-left ${
                    formData.paymentMethod === "mobile"
                      ? "border-blue-500 bg-blue-50"
                      : "border-slate-200 hover:border-slate-300"
                  }`}
                >
                  <div className="flex items-center justify-between">
                    <div>
                      <p className="font-semibold text-slate-900">Mobile Money</p>
                      <p className="text-xs text-slate-600">MTN, Orange Money</p>
                    </div>
                    <Phone className={`w-5 h-5 ${
                      formData.paymentMethod === "mobile" ? "text-blue-600" : "text-slate-400"
                    }`} />
                  </div>
                </button>

                <button
                  onClick={() => handleInputChange("paymentMethod", "card")}
                  className={`w-full p-4 rounded-xl border-2 transition-all text-left ${
                    formData.paymentMethod === "card"
                      ? "border-purple-500 bg-purple-50"
                      : "border-slate-200 hover:border-slate-300"
                  }`}
                >
                  <div className="flex items-center justify-between">
                    <div>
                      <p className="font-semibold text-slate-900">Carte bancaire</p>
                      <p className="text-xs text-slate-600">Visa, Mastercard</p>
                    </div>
                    <CreditCard className={`w-5 h-5 ${
                      formData.paymentMethod === "card" ? "text-purple-600" : "text-slate-400"
                    }`} />
                  </div>
                </button>
              </div>
            </div>

            <div className="bg-gradient-to-r from-amber-50 to-orange-50 rounded-xl p-4 border border-amber-200">
              <div className="flex items-center justify-between mb-2">
                <span className="text-slate-700 font-medium">Prix total estimé</span>
                <span className="text-3xl font-bold text-slate-900">
                  {vehicleTypes.find(v => v.id === formData.vehicleType)?.price}
                </span>
              </div>
              <p className="text-xs text-slate-600">
                Le prix final peut varier selon le trajet réel
              </p>
            </div>
          </div>
        );

      default:
        return null;
    }
  };

  return (
    <div className="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 p-4 flex items-center justify-center">
      <button
        onClick={() => setShowModal(true)}
        className="bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-slate-900 px-8 py-4 rounded-xl font-bold text-lg shadow-lg hover:shadow-xl transition-all"
      >
        Commencons !
      </button>

      {showModal && (
        <div className="fixed inset-0 bg-black bg-opacity-60 z-50 flex items-center justify-center p-4 animate-in fade-in duration-200">
          <div className="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-hidden shadow-2xl animate-in zoom-in duration-200">
            {/* Header */}
            <div className="bg-gradient-to-r from-amber-400 to-amber-500 p-6">
              <div className="flex items-center justify-between mb-4">
                <div className="flex items-center gap-3">
                  <div className="w-10 h-10 bg-white rounded-xl flex items-center justify-center shadow-md">
                    <span className="text-xl font-bold text-slate-900">T</span>
                  </div>
                  <div>
                    <h2 className="text-xl font-bold text-slate-900">
                      Nouvelle réservation
                    </h2>
                    <p className="text-sm text-slate-800">Étape {currentStep} sur {totalSteps}</p>
                  </div>
                </div>
                <button
                  onClick={() => {
                    setShowModal(false);
                    setCurrentStep(1);
                  }}
                  className="p-2 hover:bg-white hover:bg-opacity-20 rounded-lg transition-all"
                >
                  <X className="w-6 h-6 text-slate-900" />
                </button>
              </div>

              {/* Progress Bar */}
              <div className="flex gap-2">
                {[...Array(totalSteps)].map((_, i) => (
                  <div
                    key={i}
                    className={`h-2 rounded-full flex-1 transition-all duration-300 ${
                      i + 1 <= currentStep
                        ? "bg-slate-900"
                        : "bg-white bg-opacity-40"
                    }`}
                  />
                ))}
              </div>
            </div>

            {/* Content */}
            <div className="p-6 overflow-y-auto max-h-[calc(90vh-280px)]">
              {renderStepContent()}
            </div>

            {/* Footer */}
            <div className="border-t border-slate-200 p-6 bg-slate-50">
              <div className="flex gap-3">
                {currentStep > 1 && (
                  <button
                    onClick={prevStep}
                    className="px-6 py-3 rounded-xl border-2 border-slate-300 text-slate-700 font-semibold hover:bg-slate-100 transition-all flex items-center gap-2"
                  >
                    <ChevronLeft className="w-5 h-5" />
                    Précédent
                  </button>
                )}

                {currentStep < totalSteps ? (
                  <button
                    onClick={nextStep}
                    className="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white px-6 py-3 rounded-xl font-semibold transition-all flex items-center justify-center gap-2 shadow-lg"
                  >
                    Suivant
                    <ChevronRight className="w-5 h-5" />
                  </button>
                ) : (
                  <button
                    onClick={handleSubmit}
                    className="flex-1 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white px-6 py-3 rounded-xl font-semibold transition-all flex items-center justify-center gap-2 shadow-lg"
                  >
                    <Check className="w-5 h-5" />
                    Confirmer la réservation
                  </button>
                )}
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}