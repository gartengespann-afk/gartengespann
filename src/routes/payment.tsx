import { createFileRoute, Link } from "@tanstack/react-router";
import { Banknote, Clock3, Mail, ShieldCheck } from "lucide-react";
import { Header } from "@/components/site/Header";
import { Footer } from "@/components/site/Footer";
import { PageHeader } from "@/components/site/PageHeader";
import { useLang, type Lang } from "@/lib/i18n";

export const Route = createFileRoute("/payment")({
  head: () => ({
    meta: [
      { title: "Paiement par virement – GARTEN-GESPANN" },
      {
        name: "description",
        content:
          "Informations sur le règlement des commandes par virement bancaire.",
      },
    ],
  }),
  component: PaymentPage,
});

type Content = {
  title: string;
  intro: string;
  blocks: Array<{
    icon: typeof Banknote;
    title: string;
    intro?: string;
    bullets: string[];
  }>;
  contactTitle: string;
  contactText: string;
  contactButton: string;
};

const CONTENT: Record<Lang, Content> = {
  fr: {
    title: "Paiement par virement bancaire",
    intro:
      "Les commandes sont finalisées par virement bancaire. Après validation de votre commande, vous recevez un e-mail contenant les coordonnées nécessaires.",
    blocks: [
      {
        icon: Banknote,
        title: "1. Validez votre commande",
        bullets: [
          "Renseignez vos informations de livraison et validez votre panier.",
          "Votre commande est enregistrée comme en attente de paiement.",
          "Vous êtes ensuite redirigé vers la page de remerciement.",
        ],
      },
      {
        icon: Mail,
        title: "2. Consultez votre e-mail",
        bullets: [
          "Ouvrez l'e-mail envoyé après votre commande.",
          "Vous y trouverez les coordonnées bancaires et la référence de votre commande.",
          "Effectuez votre virement avec cette référence.",
        ],
      },
      {
        icon: Clock3,
        title: "3. Réservation et traitement",
        bullets: [
          "Nous vous conseillons de régler dans les plus brefs délais afin de réserver vos articles.",
          "Une fois le virement reçu, nous préparons et expédions votre commande immédiatement.",
        ],
      },
      {
        icon: ShieldCheck,
        title: "4. Besoin d'aide",
        bullets: [
          "Vous ne trouvez pas l'e-mail ? Vérifiez vos courriers indésirables.",
          "Pour protéger les adresses contre les abus, le site peut envoyer au maximum 3 e-mails à la même adresse sur 24 heures. Si cette limite est atteinte, contactez-nous pour recevoir une assistance.",
          "Pour toute question, contactez-nous à Kontakt@gartengespann.de.",
        ],
      },
    ],
    contactTitle: "Une question sur le règlement ?",
    contactText:
      "Notre équipe vous aide à vérifier les coordonnées bancaires ou la référence de votre commande.",
    contactButton: "Nous contacter",
  },
  de: {
    title: "Zahlung per Banküberweisung",
    intro:
      "Bestellungen werden per Banküberweisung bezahlt. Nach Abschluss Ihrer Bestellung erhalten Sie eine E-Mail mit den erforderlichen Bankdaten.",
    blocks: [
      {
        icon: Banknote,
        title: "1. Bestellung abschließen",
        bullets: [
          "Geben Sie Ihre Lieferdaten ein und bestätigen Sie Ihren Warenkorb.",
          "Ihre Bestellung wird als ausstehende Zahlung registriert.",
          "Anschließend gelangen Sie zur Dankeseite.",
        ],
      },
      {
        icon: Mail,
        title: "2. E-Mail prüfen",
        bullets: [
          "Öffnen Sie die E-Mail, die nach Ihrer Bestellung versendet wurde.",
          "Dort finden Sie die Bankdaten und die Bestellreferenz.",
          "Führen Sie die Überweisung mit dieser Referenz durch.",
        ],
      },
      {
        icon: Clock3,
        title: "3. Reservierung und Versand",
        bullets: [
          "Wir empfehlen, so schnell wie möglich zu bezahlen, damit Ihre Artikel reserviert bleiben.",
          "Sobald die Überweisung eingegangen ist, bereiten und versenden wir Ihre Bestellung sofort.",
        ],
      },
      {
        icon: ShieldCheck,
        title: "4. Hilfe",
        bullets: [
          "E-Mail nicht gefunden? Prüfen Sie Ihren Spam-Ordner.",
          "Zum Schutz vor Missbrauch kann die Website höchstens 3 E-Mails an dieselbe Adresse innerhalb von 24 Stunden senden. Wenn diese Grenze erreicht ist, kontaktieren Sie uns für Unterstützung.",
          "Bei Fragen kontaktieren Sie uns unter Kontakt@gartengespann.de.",
        ],
      },
    ],
    contactTitle: "Fragen zur Zahlung?",
    contactText:
      "Unser Team hilft Ihnen bei Bankdaten oder der Referenz Ihrer Bestellung.",
    contactButton: "Kontakt aufnehmen",
  },
  en: {
    title: "Payment by bank transfer",
    intro:
      "Orders are completed by bank transfer. After placing your order, you receive an email containing the necessary bank details.",
    blocks: [
      {
        icon: Banknote,
        title: "1. Place your order",
        bullets: [
          "Enter your delivery details and confirm your cart.",
          "Your order is recorded as awaiting payment.",
          "You are then redirected to the thank-you page.",
        ],
      },
      {
        icon: Mail,
        title: "2. Check your email",
        bullets: [
          "Open the email sent after your order.",
          "It contains the bank details and your order reference.",
          "Make the transfer using that reference.",
        ],
      },
      {
        icon: Clock3,
        title: "3. Reservation and fulfilment",
        bullets: [
          "We recommend paying as soon as possible to keep your items reserved.",
          "Once the transfer is received, we prepare and ship your order immediately.",
        ],
      },
      {
        icon: ShieldCheck,
        title: "4. Need help?",
        bullets: [
          "Cannot find the email? Check your spam folder.",
          "To protect addresses from abuse, the website may send no more than 3 emails to the same address within 24 hours. If this limit is reached, contact us for assistance.",
          "For any question, contact us at Kontakt@gartengespann.de.",
        ],
      },
    ],
    contactTitle: "Questions about payment?",
    contactText:
      "Our team can help you check the bank details or your order reference.",
    contactButton: "Contact us",
  },
};

function PaymentPage() {
  const { lang } = useLang();
  const content = CONTENT[lang] ?? CONTENT.de;

  return (
    <div className="min-h-screen flex flex-col bg-background">
      <Header />
      <PageHeader title={content.title} />
      <main className="container mx-auto flex-1 px-4 py-10 md:py-14">
        <div className="mx-auto max-w-5xl">
          <section className="rounded-2xl border bg-card p-6 shadow-sm md:p-8">
            <p className="text-sm leading-relaxed text-muted-foreground md:text-base">
              {content.intro}
            </p>
          </section>
          <div className="mt-8 grid gap-4 md:mt-10 md:gap-6">
            {content.blocks.map((block) => (
              <section key={block.title} className="rounded-2xl border bg-card p-6 shadow-sm md:p-8">
                <div className="mb-4 flex items-start gap-3">
                  <div className="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/5 text-accent">
                    <block.icon className="h-5 w-5" />
                  </div>
                  <h2 className="text-xl font-semibold leading-tight text-foreground md:text-2xl">
                    {block.title}
                  </h2>
                </div>
                <ul className="space-y-2 text-sm text-muted-foreground md:text-base">
                  {block.bullets.map((bullet) => (
                    <li key={bullet} className="flex gap-2">
                      <span className="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-accent" />
                      <span className="leading-relaxed">{bullet}</span>
                    </li>
                  ))}
                </ul>
              </section>
            ))}
          </div>
          <section className="mt-8 rounded-2xl border bg-gradient-to-br from-primary to-primary/85 p-6 text-primary-foreground shadow-sm md:mt-10 md:p-8">
            <h2 className="text-xl font-semibold md:text-2xl">{content.contactTitle}</h2>
            <p className="mt-2 max-w-3xl text-sm leading-relaxed text-primary-foreground/85 md:text-base">
              {content.contactText}
            </p>
            <div className="mt-5">
              <Link
                to="/contact"
                className="inline-flex items-center justify-center rounded-md bg-accent px-5 py-2.5 text-sm font-medium text-accent-foreground transition-colors hover:bg-accent/90"
              >
                {content.contactButton}
              </Link>
            </div>
          </section>
        </div>
      </main>
      <Footer />
    </div>
  );
}
